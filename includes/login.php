<?php
if(isset($_POST['login']))
{
$email=$_POST['email'];
$password=md5($_POST['password']);
$sql ="SELECT EmailId,Password,FullName FROM tblusers WHERE EmailId=:email and Password=:password";
$query= $dbh -> prepare($sql);
$query-> bindParam(':email', $email, PDO::PARAM_STR);
$query-> bindParam(':password', $password, PDO::PARAM_STR);
$query-> execute();
$results=$query->fetchAll(PDO::FETCH_OBJ);
if($query && $query->rowCount() > 0)
{
$_SESSION['login']=$_POST['email'];
$_SESSION['fname'] = !empty($results[0]->FullName) ? $results[0]->FullName : 'User';
$currentpage = !empty($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : 'index.php';
$currentpage = preg_replace('/:[0-9]+/', '', $currentpage);
echo "<script type='text/javascript'> window.location.href = '$currentpage'; </script>";
exit;
} else{
  
  echo "<script>alert('Invalid Details');</script>";

}

}

?>

<div class="modal fade" id="loginform">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h3 class="modal-title"><i class="fa fa-user" style="color:#e11d48;"></i> Customer Login</h3>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="login_wrap">
            <div class="col-md-12 col-sm-6">
              <p style="font-size:12px; color:#64748b; margin-bottom:14px;"><i class="fa fa-info-circle"></i> Log in to your <strong>Customer Account</strong> to book bikes and manage rentals.</p>
              <form method="post">
                <div class="form-group">
                  <input type="email" class="form-control" name="email" placeholder="Email address*" required>
                </div>
                <div class="form-group">
                  <input type="password" class="form-control" name="password" placeholder="Password*" required>
                </div>
                <div class="form-group checkbox">
                  <input type="checkbox" id="remember">
               
                </div>
                <div class="form-group">
                  <input type="submit" name="login" value="Customer Login" class="btn btn-block">
                </div>
              </form>
            </div>
           
          </div>
        </div>
      </div>
      <div class="modal-footer text-center">
        <p>Don't have a customer account? <a href="#signupform" data-toggle="modal" data-dismiss="modal">Signup Here</a></p>
        <p><a href="#forgotpassword" data-toggle="modal" data-dismiss="modal">Forgot Password ?</a></p>
        <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:10px; margin-top:10px;">
          <p style="margin-bottom:4px; font-size:12px; color:#991b1b; font-weight:bold;"><i class="fa fa-shield"></i> Are you an Administrator?</p>
          <a href="admin/index.php" class="btn btn-danger btn-xs uppercase" style="font-weight:bold; background:#b91c1c; border-color:#991b1b; color:#fff;"><i class="fa fa-lock"></i> Open Admin Login Panel (admin/index.php)</a>
        </div>
      </div>
    </div>
  </div>
</div>