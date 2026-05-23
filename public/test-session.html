<!DOCTYPE html>
<html>
<head>
  <title>Session Test</title>
</head>
<body>
  <h1>InnSync Session Cookie Test</h1>
  <p>This page tests if the session cookie persists after login and redirect.</p>
  
  <h2>Step 1: Login</h2>
  <button onclick="testLogin()">Login with Guest Account</button>
  <pre id="loginResult"></pre>
  
  <h2>Step 2: Check Session (auto after login)</h2>
  <pre id="sessionResult"></pre>

  <script>
    async function testLogin() {
      try {
        const res = await fetch('/InnSync/api/auth.php?action=login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'include',
          body: JSON.stringify({
            email: 'admin@innsync.local',
            password: 'Admin@12345'
          })
        });
        const data = await res.json();
        document.getElementById('loginResult').textContent = JSON.stringify(data, null, 2);
        
        // After login, check current session
        setTimeout(() => checkSession(), 500);
      } catch (err) {
        document.getElementById('loginResult').textContent = 'Error: ' + err.message;
      }
    }

    async function checkSession() {
      try {
        const res = await fetch('/InnSync/api/auth.php?action=me', {
          credentials: 'include'
        });
        const data = await res.json();
        document.getElementById('sessionResult').textContent = JSON.stringify(data, null, 2);
      } catch (err) {
        document.getElementById('sessionResult').textContent = 'Error: ' + err.message;
      }
    }
  </script>
</body>
</html>
