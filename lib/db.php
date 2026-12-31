<?php
require_once("config.php");
require_once("crypt.php");
require_once("getTheme.php");
require_once("getLang.php");
require_once("apiReplyError.php");
require_once("tables.php");
require_once(__DIR__ . "/requestLog.php");
require_once(__DIR__ . "/../models/User.php");
require_once(__DIR__ . "/../models/LoginSession.php");
require_once(__DIR__ . "/../models/ApiToken.php");
require_once(__DIR__ . "/../lib/apiTokens.php");
require_once("loginSession.php");
require_once(__DIR__ . "/request.php");
require_once(__DIR__ . "/session.php");
require_once(__DIR__ . "/securityHeaders.php");
app_send_csp_header();
require_once(__DIR__ . "/avatar.php");

// Enable the MYSQL Error strict reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Connect to the database
try {
    $db = new mysqli($config["dbHost"], $config["dbUsername"], $config["dbPassword"], $config["dbDatabase"]);
} catch (Exception $e ) {
    api_reply_error("Error connecting to the database.", "DatabaseConnectionError", 500);
}

$db->set_charset("utf8mb4");
request_log_register();

// Get the logged in user from the remember me cookie (skip for API endpoints)
if (!isset($apiMode) && !isset($user) && isset($_COOKIE["user"])) {
    try {
        $cookieUser = json_decode(aes_decrypt($_COOKIE["user"], true), true);
        if (!is_array($cookieUser) || empty($cookieUser["id"])) {
            throw new Exception("Invalid session cookie");
        }
        $user = User::getById((string)$cookieUser["id"])->fetch_assoc();
        
        // Logout the user if it does not exists anymore
        if (is_null($user)) {
            login_cookie_clear();
            header("Location: /");
            exit;
        }

        // Reject revoked sessions and upgrade legacy cookies to tracked sessions.
        if (!login_session_validate_payload($cookieUser, (int)$user["id"], true)) {
            login_cookie_clear();
            header("Location: /");
            exit;
        }

        // Avatar of the current user, kept in sync with the session
        $user["avatar_url"] = user_avatar_url($user);
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION["user_avatar_url"] = $user["avatar_url"];
        }

        // Approval check
        $uri = $_SERVER["REQUEST_URI"] ?? "/";
        $uriPath = parse_url($uri, PHP_URL_PATH);
        if (!is_string($uriPath) || $uriPath === "") {
            $uriPath = "/";
        }
        $allowedWithoutApproval = in_array($uriPath, ["/approval", "/approval.php", "/", "/index.php", "/documentation", "/documentation.php", "/admin", "/admin.php"], true)
            || str_starts_with($uriPath, "/admin/");
        if (!$user["approved"]) {
            if (!$allowedWithoutApproval) {
                header("Location: /approval");
                exit;
            }
        } else {
            if ($uriPath === "/approval" || $uriPath === "/approval.php") {
                header("Location: /home");
                exit;
            }
        }
    } catch (Exception $e) {
        if (!headers_sent()) {
            setcookie("user", "", app_cookie_options(time() - 3600, true));
        }
        exit("Session error.");
    }
}

/** Execute a prepared statement query */
function exec_query(string $sql, $params=NULL) {
    global $db;
    
    try {  
        if (is_null($params)) {
            $result = $db->query($sql);
        } else {
            $stmt = $db->prepare($sql);

            // Bind the params
            $refs = array();
            foreach ($params as $key => $value) {
                $refs[$key] = &$params[$key];
            }
            call_user_func_array(array($stmt, 'bind_param'), $refs);

            $stmt->execute(); 
            $result = $stmt->get_result();
            $stmt->close();
        }
        
        return $result;

    } catch (Exception $e) {
      if (isset($migrationMode)) {
        throw $e;
      }
      if (isset($config) && $config["appEnv"] !== "local") {
        api_reply_error("An error occured while processing the request.", "InternalServerError", 500);
      } else {
        api_reply_error($e->getMessage(), "InternalServerError", 500);
      }
    }
}

/**
 * Escape a string to be rendered inside a js function call
 */
function escapeChars(string $string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
