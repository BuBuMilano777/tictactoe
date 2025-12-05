const express = require('express');
const http = require('http');
const { Server } = require('socket.io');
const sqlite3 = require('sqlite3').verbose();
const session = require('express-session');
const path = require('path');

// --- Konfiguration ---
const app = express();
const server = http.createServer(app);
const io = new Server(server);
const PORT = 3000;

// --- Datenbank Setup (SQLite) ---
const db = new sqlite3.Database('./tictactoe.db', (err) => {
    if (err) console.error("DB Fehler:", err.message);
    else console.log("Verbunden mit SQLite Datenbank.");
});

// Tabellen erstellen
db.serialize(() => {
    // Matches Tabelle für die Historie
    db.run(`CREATE TABLE IF NOT EXISTS matches (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        player_x TEXT,
        player_o TEXT,
        winner TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )`);
});

// --- Middleware ---
app.use(express.json());
app.use(express.static(path.join(__dirname, 'public')));
app.use(session({
    secret: 'secret-key-tictactoe',
    resave: false,
    saveUninitialized: true,
    cookie: { secure: false } // false für http (localhost)
}));

// --- Hardcodierte Benutzer ---
const USERS = {
    'tristan': 'ratri',
    'maranzina': 'ginger',
    'root': 'tictac'
};

// --- HTTP Routen ---

// Login API
app.post('/api/login', (req, res) => {
    const { username, password } = req.body;
    if (USERS[username] && USERS[username] === password) {
        req.session.user = username;
        res.json({ success: true, username: username });
    } else {
        res.status(401).json({ success: false, message: 'Ungültiger Benutzername oder Passwort' });
    }
});

// Logout API
app.post('/api/logout', (req, res) => {
    req.session.destroy();
    res.json({ success: true });
});

// Check Session
app.get('/api/me', (req, res) => {
    if (req.session.user) {
        res.json({ loggedIn: true, username: req.session.user });
    } else {
        res.json({ loggedIn: false });
    }
});

// --- Spiel-Status Speicher (In-Memory) ---
let lobbyUsers = {}; // socketId -> username
let games = {}; // roomId -> GameObject

// --- Socket.io Logik ---

io.on('connection', (socket) => {
    console.log('Ein Benutzer hat sich verbunden:', socket.id);

    // Benutzer betritt Lobby
    socket.on('join_lobby', (username) => {
        // Prüfen ob User schon drin ist (einfache Logik: kick alten Socket oder erlaube neu)
        lobbyUsers[socket.id] = { username: username, status: 'waiting', socketId: socket.id };
        io.emit('lobby_update', Object.values(lobbyUsers).map(u => u.username));
        checkMatchmaking();
    });

    // Spielerzug
    socket.on('make_move', (data) => {
        handleMove(socket, data);
    });

    // Disconnect
    socket.on('disconnect', () => {
        handleDisconnect(socket);
    });
});

function checkMatchmaking() {
    // Finde alle wartenden Spieler
    const waitingSockets = Object.keys(lobbyUsers).filter(id => lobbyUsers[id].status === 'waiting');

    if (waitingSockets.length >= 2) {
        // Nimm die ersten beiden
        const p1Id = waitingSockets[0];
        const p2Id = waitingSockets[1];
        
        // Status ändern
        lobbyUsers[p1Id].status = 'matched';
        lobbyUsers[p2Id].status = 'matched';

        const roomId = 'game_' + p1Id + '_' + p2Id;
        const p1Socket = io.sockets.sockets.get(p1Id);
        const p2Socket = io.sockets.sockets.get(p2Id);

        if (p1Socket && p2Socket) {
            p1Socket.join(roomId);
            p2Socket.join(roomId);

            // Countdown starten
            let count = 5;
            const interval = setInterval(() => {
                io.to(roomId).emit('countdown', count);
                count--;
                if (count < 0) {
                    clearInterval(interval);
                    startGame(roomId, p1Id, p2Id, true); // true = Erstes Spiel (random start)
                }
            }, 1000);
        }
    }
}

function startGame(roomId, p1Id, p2Id, isFirstGame, lastStarterId = null, lastResult = null) {
    const p1Name = lobbyUsers[p1Id].username;
    const p2Name = lobbyUsers[p2Id].username;

    // Startspieler bestimmen
    let starterId;
    if (isFirstGame) {
        // Zufall beim ersten Spiel
        starterId = Math.random() < 0.5 ? p1Id : p2Id;
    } else {
        // Regeln für Folgespiele
        if (lastResult === 'draw') {
            // Bei Unentschieden: Der, der vorher NICHT angefangen hat, fängt an
            starterId = (lastStarterId === p1Id) ? p2Id : p1Id;
        } else {
            // Bei Sieg: Zufällig neu (laut Anforderung Punkt 5)
            starterId = Math.random() < 0.5 ? p1Id : p2Id;
        }
    }

    // Rollen zuweisen: Starter ist immer X
    const playerX = starterId;
    const playerO = (starterId === p1Id) ? p2Id : p1Id;

    // Spielzustand initialisieren oder Scores übernehmen
    let scores = { [p1Name]: 0, [p2Name]: 0 };
    if (games[roomId] && games[roomId].scores) {
        scores = games[roomId].scores;
    }

    games[roomId] = {
        board: Array(9).fill(null),
        turn: playerX, // ID des Spielers, der dran ist
        playerX: playerX,
        playerO: playerO,
        p1Id: p1Id, // Referenz um Scores zuzuordnen
        p2Id: p2Id,
        p1Name: p1Name,
        p2Name: p2Name,
        scores: scores,
        starterId: starterId // Merken für Draw-Logik
    };

    io.to(roomId).emit('game_start', {
        roomId: roomId,
        players: {
            X: lobbyUsers[playerX].username,
            O: lobbyUsers[playerO].username
        },
        turn: lobbyUsers[starterId].username,
        symbol: 'X', // Initiale Info, wird clientseitig geprüft
        scores: scores
    });
    
    // Sende individuelle Info an jeden Spieler ("Du bist X")
    io.to(playerX).emit('role_assign', 'X');
    io.to(playerO).emit('role_assign', 'O');
}

function handleMove(socket, data) {
    const { roomId, index } = data;
    const game = games[roomId];

    if (!game) return;
    if (game.turn !== socket.id) return; // Nicht am Zug
    if (game.board[index] !== null) return; // Feld belegt

    // Symbol setzen
    const symbol = (socket.id === game.playerX) ? 'X' : 'O';
    game.board[index] = symbol;

    // Zug wechseln
    const nextTurn = (socket.id === game.playerX) ? game.playerO : game.playerX;
    game.turn = nextTurn;

    // Update senden
    io.to(roomId).emit('update_board', {
        board: game.board,
        turn: lobbyUsers[nextTurn].username
    });

    checkWin(roomId, game);
}

function checkWin(roomId, game) {
    const wins = [
        [0,1,2], [3,4,5], [6,7,8], // Horizontal
        [0,3,6], [1,4,7], [2,5,8], // Vertikal
        [0,4,8], [2,4,6]           // Diagonal
    ];

    let winnerSymbol = null;

    for (let combo of wins) {
        const [a, b, c] = combo;
        if (game.board[a] && game.board[a] === game.board[b] && game.board[a] === game.board[c]) {
            winnerSymbol = game.board[a];
            break;
        }
    }

    if (winnerSymbol) {
        finishGame(roomId, game, winnerSymbol);
    } else if (!game.board.includes(null)) {
        finishGame(roomId, game, 'draw');
    }
}

function finishGame(roomId, game, result) {
    let winnerName = null;
    let resultType = 'draw';

    if (result === 'X') {
        winnerName = lobbyUsers[game.playerX].username;
        game.scores[winnerName]++;
        resultType = 'win';
        saveMatchToDB(lobbyUsers[game.playerX].username, lobbyUsers[game.playerO].username, winnerName);
    } else if (result === 'O') {
        winnerName = lobbyUsers[game.playerO].username;
        game.scores[winnerName]++;
        resultType = 'win';
        saveMatchToDB(lobbyUsers[game.playerX].username, lobbyUsers[game.playerO].username, winnerName);
    } else {
        // Draw
        saveMatchToDB(lobbyUsers[game.playerX].username, lobbyUsers[game.playerO].username, null);
    }

    io.to(roomId).emit('game_over', {
        result: resultType,
        winner: winnerName,
        scores: game.scores
    });

    // Automatischer Neustart nach 3 Sekunden
    setTimeout(() => {
        // Prüfen ob noch beide da sind
        if (lobbyUsers[game.p1Id] && lobbyUsers[game.p2Id]) {
             startGame(roomId, game.p1Id, game.p2Id, false, game.starterId, resultType);
        }
    }, 3000);
}

function saveMatchToDB(pX, pO, winner) {
    const stmt = db.prepare("INSERT INTO matches (player_x, player_o, winner) VALUES (?, ?, ?)");
    stmt.run(pX, pO, winner, (err) => {
        if (err) console.error("DB Insert Fehler", err);
    });
    stmt.finalize();
}

function handleDisconnect(socket) {
    // Entferne aus Lobby
    if (lobbyUsers[socket.id]) {
        console.log(`User ${lobbyUsers[socket.id].username} disconnected.`);
        delete lobbyUsers[socket.id];
        io.emit('lobby_update', Object.values(lobbyUsers).map(u => u.username));
    }

    // Prüfe auf aktive Spiele
    for (const roomId in games) {
        const game = games[roomId];
        if (game.p1Id === socket.id || game.p2Id === socket.id) {
            // Informiere den anderen
            io.to(roomId).emit('opponent_left');
            delete games[roomId]; // Spiel löschen
            
            // Der verbleibende Spieler muss zurück in die Lobby-Status Logik
            // (Hier einfachheitshalber: Reload erzwingen oder Lobby neu joinen clientseitig)
        }
    }
}

server.listen(PORT, () => {
    console.log(`Server läuft auf http://localhost:${PORT}`);
});