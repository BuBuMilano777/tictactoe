<?php
function render_header(string $title, array $config): void
{
    $username = $_SESSION['user']['username'] ?? null;
    echo "<!DOCTYPE html>\n";
    echo "<html lang=\"de\">\n<head>\n";
    echo "<meta charset=\"UTF-8\">\n";
    echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n";
    echo "<title>" . htmlspecialchars($title) . "</title>\n";
    echo "<link rel=\"stylesheet\" href=\"/assets/styles.css\">\n";
    echo "</head>\n<body>\n";
    echo "<div class=\"container\">\n";
    echo "<nav>\n";
    echo "<a href=\"/index.php\">Start</a>";
    if ($username) {
        echo "<a href=\"/lobby.php\">Lobby</a>";
        echo "<a href=\"/stats.php\">Statistiken</a>";
        echo "<a href=\"/logout.php\">Logout</a>";
    } else {
        echo "<a href=\"/register.php\">Registrieren</a>";
        echo "<a href=\"/login.php\">Login</a>";
    }
    echo "</nav>\n";
    if ($username) {
        echo "<p>Eingeloggt als <strong>" . htmlspecialchars($username) . "</strong></p>\n";
    }
}

function render_footer(): void
{
    echo "</div>\n</body>\n</html>";
}
