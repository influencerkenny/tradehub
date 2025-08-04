<?php
session_start();
session_destroy();
echo "<h1>Session Cleared</h1>";
echo "<p>Your session has been cleared. You can now try logging in again.</p>";
echo "<a href='auth/login.php'>Go to Login Page</a>";
?> 