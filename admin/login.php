<?php
session_start();
error_reporting(0);
include('includes/dbconnection.php');

if(isset($_POST['login']))
{
    $adminname = $_POST['adminname'];
    $password  = $_POST['password'];

    $stmt = $con->prepare("SELECT ID, UserName, Password, Status FROM tbladmin WHERE AdminName=?");
    $stmt->bind_param("s", $adminname);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if($user['Status'] == 0) {
            echo '<script>alert("Votre compte a été désactivé. Veuillez contacter l\'administrateur.")</script>';
        } else {
            if(password_verify($password, $user['Password'])) {
                $_SESSION['imsaid'] = $user['ID'];
                header('location:dashboard.php');
                exit();
            } else if(md5($password) == $user['Password']) {
                $_SESSION['imsaid'] = $user['ID'];
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $con->prepare("UPDATE tbladmin SET Password=? WHERE ID=?");
                $update_stmt->bind_param("si", $new_hash, $user['ID']);
                $update_stmt->execute();
                header('location:dashboard.php');
                exit();
            } else {
                echo '<script>alert("Mot de passe incorrect. Veuillez réessayer.")</script>';
            }
        }
    } else {
        echo '<script>alert("Nom d\'administrateur invalide. Veuillez réessayer.")</script>';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ETS D.A — Connexion</title>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:wght@300;400;600;700&family=Barlow+Condensed:wght@700;900&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

    :root {
      --accent:  #1A56C4;
      --accent2: #38A0E8;
      --dark:    #0D1A2E;
      --gray:    #5A6A8A;
      --bg:      #EEF3FA;
      --bg2:     #E2ECF7;
      --white:   #FFFFFF;
    }

    html, body {
      min-height: 100vh;
      font-family: 'Barlow', sans-serif;
      background: var(--bg);
      color: var(--dark);
    }

    /* ── BACKGROUND PATTERN ── */
    body {
      background-image:
        linear-gradient(rgba(26,86,196,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(26,86,196,0.04) 1px, transparent 1px);
      background-size: 50px 50px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }

    /* ── TOP ACCENT BAR ── */
    body::before {
      content: '';
      position: fixed;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: linear-gradient(90deg, var(--accent), var(--accent2));
    }

    /* ── CARD ── */
    .login-card {
      width: 100%;
      max-width: 420px;
      background: var(--white);
      border: 1px solid rgba(26,86,196,0.12);
      box-shadow: 0 20px 60px rgba(26,86,196,0.10), 0 4px 20px rgba(0,0,0,0.05);
      padding: 3rem 2.5rem 2.5rem;
      position: relative;
      animation: fadeUp 0.6s ease forwards;
      opacity: 0;
    }

    .login-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: linear-gradient(90deg, var(--accent), var(--accent2));
    }

    /* ── LOGO ── */
    .login-logo {
      text-align: center;
      margin-bottom: 2rem;
    }

    .login-logo .brand {
      font-family: 'Bebas Neue', sans-serif;
      font-size: 3rem;
      letter-spacing: 6px;
      color: var(--accent);
      line-height: 1;
    }
    .login-logo .brand span { color: var(--accent2); }

    .login-logo .subtitle {
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 3px;
      text-transform: uppercase;
      color: var(--gray);
      margin-top: 0.3rem;
    }

    /* ── DIVIDER ── */
    .divider {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-bottom: 2rem;
    }
    .divider::before, .divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background: rgba(26,86,196,0.1);
    }
    .divider span {
      font-size: 0.65rem;
      font-weight: 700;
      letter-spacing: 3px;
      text-transform: uppercase;
      color: var(--gray);
    }

    /* ── FORM ── */
    .form-group {
      display: flex;
      flex-direction: column;
      gap: 0.4rem;
      margin-bottom: 1.2rem;
    }

    .form-group label {
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 2px;
      text-transform: uppercase;
      color: var(--gray);
    }

    .input-wrap {
      position: relative;
    }

    .input-wrap .icon {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      font-size: 1rem;
      color: var(--accent);
      pointer-events: none;
    }

    .input-wrap input {
      width: 100%;
      background: var(--bg);
      border: 1.5px solid rgba(26,86,196,0.15);
      color: var(--dark);
      padding: 0.85rem 1rem 0.85rem 2.8rem;
      font-family: 'Barlow', sans-serif;
      font-size: 0.95rem;
      outline: none;
      transition: border-color 0.3s, box-shadow 0.3s;
      border-radius: 2px;
    }

    .input-wrap input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(26,86,196,0.08);
      background: var(--white);
    }

    .input-wrap input::placeholder { color: var(--gray); opacity: 0.6; }

    /* ── SUBMIT ── */
    .btn-login {
      width: 100%;
      background: var(--accent);
      color: white;
      padding: 1rem;
      font-family: 'Barlow', sans-serif;
      font-weight: 700;
      font-size: 0.9rem;
      letter-spacing: 2px;
      text-transform: uppercase;
      border: none;
      cursor: pointer;
      margin-top: 0.5rem;
      transition: background 0.3s, transform 0.2s;
      border-radius: 2px;
    }
    .btn-login:hover { background: #1444a0; transform: translateY(-1px); }
    .btn-login:active { transform: translateY(0); }

    /* ── BACK LINK ── */
    .back-link {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      margin-top: 1.8rem;
      font-size: 0.78rem;
      font-weight: 600;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      color: var(--gray);
      text-decoration: none;
      transition: color 0.3s;
    }
    .back-link:hover { color: var(--accent); }
    .back-link .arrow { font-size: 0.9rem; transition: transform 0.3s; }
    .back-link:hover .arrow { transform: translateX(-3px); }

    /* ── FOOTER TEXT ── */
    .login-footer {
      margin-top: 2.5rem;
      font-size: 0.72rem;
      color: rgba(90,106,138,0.5);
      letter-spacing: 1px;
      text-align: center;
    }

    /* ── ANIMATION ── */
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(24px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 480px) {
      .login-card { padding: 2rem 1.5rem; margin: 1rem; }
    }
  </style>
</head>
<body>

  <div class="login-card">

    <!-- Logo -->
    <div class="login-logo">
      <div class="brand">ETS<span>D.A</span></div>
      <div class="subtitle">Espace Administration</div>
    </div>

    <div class="divider"><span>Connexion</span></div>

    <!-- Form -->
    <form method="post" autocomplete="off">

      <div class="form-group">
        <label for="adminname">Nom d'administrateur</label>
        <div class="input-wrap">
          <span class="icon">👤</span>
          <input type="text" id="adminname" name="adminname" placeholder="Entrez votre identifiant" required/>
        </div>
      </div>

      <div class="form-group">
        <label for="password">Mot de passe</label>
        <div class="input-wrap">
          <span class="icon">🔒</span>
          <input type="password" id="password" name="password" placeholder="Entrez votre mot de passe" required/>
        </div>
      </div>

      <button type="submit" name="login" class="btn-login">
        Se connecter →
      </button>

    </form>

    <a href="../index.php" class="back-link">
      <span class="arrow">←</span> Retour à l'accueil
    </a>

  </div>

  <div class="login-footer">© 2025 ETS D.A — Gomboyah, Coyah</div>

</body>
</html>