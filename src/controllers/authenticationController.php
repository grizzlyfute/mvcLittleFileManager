<?php
require_once ('controllers/baseController.php');
require_once ('utils/authenticator.php');
require_once ('config.php');

class AuthenticationController extends BaseController
{
  public function loginAction()
  {
    global $CONFIG;
    $isLogged = false;
    $wantedurl = null;
    $ip = $this->getClientIp();
    $rememberme = isset($_POST['rememberme']) ? $_POST['rememberme'] == '1' : false;
    $username = isset($_POST['username']) ? $_POST['username'] : null;
    $password = isset($_POST['password']) ? $_POST['password'] : null;

    if (!$CONFIG['useauth'])
    {
      $this->redirect('?action=ls&p=/');
    }
    if ($username != null && $password != null)
    {
      $isLogged = Authenticator::login($username, $password, $rememberme);
    }

    if (isset($_REQUEST['wantedurl']))
    {
      $wantedurl = $_REQUEST['wantedurl'];
      if ($wantedurl == '' || $wantedurl == 'null') $wantedurl = null;
    }

    if ($isLogged)
    {
      error_log('[INFO] Login successfull for user "' . $username . '" url="' . $wantedurl . '" rememberme="' . ($rememberme  ? '1' : '0') . '" ip="' . $ip . '"');
      if ($wantedurl != null)
      {
        $this->redirect($wantedurl);
      }
      else
      {
        $this->redirect('?action=ls&p=' . $this->getCurrentUser()->getRootDirectory());
      }
    }
    else
    {
      error_log("[WARNING] Login failed for user '" . $username . '" url="' . $wantedurl . '" rememberme="' . ($rememberme  ? '1' : '0') . '" ip="' . $ip . '"');
      if (isset($_POST['username']))
      {
        $this->view('auth/login.php', array('msg' => $this->getTranslator()->translate('login.failed'), 'wantedurl' => $wantedurl));
      }
      else
      {
        $this->view('auth/login.php', array('wantedurl' => $wantedurl));
      }
    }
  }

  public function logoutAction()
  {
    global $CONFIG;
    $ip = $this->getClientIp();
    error_log("[INFO] Logout user '" . ($this->getCurrentUser() ? $this->getCurrentUser()->getUsername() : 'unknown') . '" ip="' . $ip . '"');
    Authenticator::logout();
    if ($CONFIG['useauth'])
    {
      $this->redirect('?action=login');
    }
    else
    {
      $this->redirect('?action=ls&p=/');
    }
  }

  private function getClientIp()
  {
    // Ensure proxy-pass proxy reverse in apache
    return $_SERVER['HTTP_X_FORWARDED_FOR']
      ?? $_SERVER['REMOTE_ADDR']
      ?? 'unknown';
  }
}
?>
