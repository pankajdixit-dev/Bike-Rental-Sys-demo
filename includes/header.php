
<header>
  <div class="default-header">
    <div class="container">
      <div class="row">
        <div class="col-sm-3 col-md-2">
          <div class="logo"> <a href="index.php"><img src="assets/images/logg2.png" alt="image"/></a> </div>
        </div>
        <div class="col-sm-9 col-md-10">
          <div class="header_info">
            <div class="header_widgets">
              <div class="circle_icon"> <i class="fa fa-envelope" aria-hidden="true"></i> </div>
              <p class="uppercase_text">For Support Mail us : </p>
              <a href="mailto:pankaj.dixit9070@gmail.com">pankaj.dixit9070@gmail.com</a> </div>
            <div class="header_widgets">
              <div class="circle_icon"> <i class="fa fa-phone" aria-hidden="true"></i> </div>
              <p class="uppercase_text">Service Helpline Call Us: </p>
              <a href="tel:8962121111">+91-8962121111</a> </div>
            <div class="social-follow">
              <ul>
                <li><a href="#"><i class="fa fa-facebook-square" aria-hidden="true"></i></a></li>
                <li><a href="#"><i class="fa fa-twitter-square" aria-hidden="true"></i></a></li>
                <li><a href="#"><i class="fa fa-linkedin-square" aria-hidden="true"></i></a></li>
                <li><a href="#"><i class="fa fa-google-plus-square" aria-hidden="true"></i></a></li>
                <li><a href="#"><i class="fa fa-instagram" aria-hidden="true"></i></a></li>
              </ul>
            </div>
   <?php   if(empty($_SESSION['login']))
	{
?>
 <div class="login_btn dropdown" style="display:inline-block; margin-left: 12px; vertical-align: middle;">
   <a href="#" class="btn btn-xs uppercase dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="padding: 6px 14px; font-weight: 600; font-size: 11px; letter-spacing: 0.5px; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
     <i class="fa fa-user-circle"></i> Login / Register <span class="caret"></span>
   </a>
   <ul class="dropdown-menu dropdown-menu-right" style="min-width: 190px; border-radius: 6px; box-shadow: 0 6px 18px rgba(0,0,0,0.15); border: 1px solid #e2e8f0; padding: 6px 0; margin-top: 6px;">
     <li style="padding: 4px 16px; font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Customer Portal</li>
     <li><a href="#loginform" data-toggle="modal" data-dismiss="modal" style="padding: 7px 16px; font-size: 13px; color: #1e293b;"><i class="fa fa-sign-in" style="color: #e11d48; width: 18px;"></i> Customer Login</a></li>
     <li><a href="#signupform" data-toggle="modal" data-dismiss="modal" style="padding: 7px 16px; font-size: 13px; color: #1e293b;"><i class="fa fa-user-plus" style="color: #0284c7; width: 18px;"></i> Customer Register</a></li>
     <li class="divider" style="margin: 6px 0; background: #e2e8f0;"></li>
     <li style="padding: 4px 16px; font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Administration</li>
     <li><a href="admin/index.php" style="padding: 7px 16px; font-size: 13px; font-weight: 600; color: #b91c1c;"><i class="fa fa-shield" style="color: #b91c1c; width: 18px;"></i> Admin Control Panel</a></li>
   </ul>
 </div>
<?php }
else{ ?>
 <div class="login_btn dropdown" style="display:inline-block; margin-left: 12px; vertical-align: middle;">
   <a href="#" class="btn btn-xs uppercase dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="padding: 6px 14px; font-weight: 600; font-size: 11px; letter-spacing: 0.5px; border-radius: 4px;">
     <i class="fa fa-user"></i> <?php echo !empty($_SESSION['fname']) ? htmlentities(substr($_SESSION['fname'], 0, 14)) : 'My Account'; ?> <span class="caret"></span>
   </a>
   <ul class="dropdown-menu dropdown-menu-right" style="min-width: 180px; border-radius: 6px; box-shadow: 0 6px 18px rgba(0,0,0,0.15); border: 1px solid #e2e8f0; padding: 6px 0; margin-top: 6px;">
     <li><a href="profile.php" style="padding: 7px 16px; font-size: 13px;"><i class="fa fa-cog" style="width: 18px;"></i> Profile Settings</a></li>
     <li><a href="my-booking.php" style="padding: 7px 16px; font-size: 13px;"><i class="fa fa-motorcycle" style="width: 18px;"></i> My Bookings</a></li>
     <li><a href="logout.php" style="padding: 7px 16px; font-size: 13px; color: #b91c1c;"><i class="fa fa-power-off" style="width: 18px;"></i> Logout</a></li>
     <li class="divider" style="margin: 6px 0; background: #e2e8f0;"></li>
     <li><a href="admin/index.php" style="padding: 7px 16px; font-size: 13px; font-weight: 600; color: #b91c1c;"><i class="fa fa-shield" style="color: #b91c1c; width: 18px;"></i> Admin Control Panel</a></li>
   </ul>
 </div>
<?php } ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Navigation -->
  <nav id="navigation_bar" class="navbar navbar-default">
    <div class="container">
      <div class="navbar-header">
        <button id="menu_slide" data-target="#navigation" aria-expanded="false" data-toggle="collapse" class="navbar-toggle collapsed" type="button"> <span class="sr-only">Toggle navigation</span> <span class="icon-bar"></span> <span class="icon-bar"></span> <span class="icon-bar"></span> </button>
      </div>
      <div class="header_wrap">
        <div class="user_login">
          <ul>
            <li class="dropdown"> <a href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-user-circle" aria-hidden="true"></i>
<?php
$email=$_SESSION['login'];
$sql ="SELECT FullName FROM tblusers WHERE EmailId=:email ";
$query= $dbh -> prepare($sql);
$query-> bindParam(':email', $email, PDO::PARAM_STR);
$query-> execute();
$results=$query->fetchAll(PDO::FETCH_OBJ);
if($query->rowCount() > 0)
{
foreach($results as $result)
	{

	 echo htmlentities($result->FullName); }}?><i class="fa fa-angle-down" aria-hidden="true"></i></a>
              <ul class="dropdown-menu">
           <?php if($_SESSION['login']){?>
            <li><a href="profile.php">Profile Settings</a></li>
              <li><a href="update-password.php">Update Password</a></li>
            <li><a href="my-booking.php">My Booking</a></li>
            <li><a href="post-testimonial.php">Post a Testimonial</a></li>
          <li><a href="my-testimonials.php">My Testimonial</a></li>
            <li><a href="logout.php">Sign Out</a></li>
            <li class="divider" style="background:#e2e8f0; height:1px; margin:5px 0;"></li>
            <li><a href="admin/index.php" style="color:#b91c1c; font-weight:bold;"><i class="fa fa-shield"></i> Admin Panel</a></li>
            <?php } else { ?>
            <li><a href="#loginform"  data-toggle="modal" data-dismiss="modal">Profile Settings</a></li>
              <li><a href="#loginform"  data-toggle="modal" data-dismiss="modal">Update Password</a></li>
            <li><a href="#loginform"  data-toggle="modal" data-dismiss="modal">My Booking</a></li>
            <li><a href="#loginform"  data-toggle="modal" data-dismiss="modal">Post a Testimonial</a></li>
          <li><a href="#loginform"  data-toggle="modal" data-dismiss="modal">My Testimonial</a></li>
            <li><a href="#loginform"  data-toggle="modal" data-dismiss="modal">Customer Sign In</a></li>
            <li class="divider" style="background:#e2e8f0; height:1px; margin:5px 0;"></li>
            <li><a href="admin/index.php" style="color:#b91c1c; font-weight:bold;"><i class="fa fa-shield"></i> Admin Login</a></li>
            <?php } ?>
          </ul>
            </li>
          </ul>
        </div>
        <div class="header_search">
          <div id="search_toggle"><i class="fa fa-search" aria-hidden="true"></i></div>
          <form action="#" method="get" id="header-search-form">
            <input type="text" placeholder="Search..." class="form-control">
            <button type="submit"><i class="fa fa-search" aria-hidden="true"></i></button>
          </form>
        </div>
      </div>
      <div class="collapse navbar-collapse" id="navigation">
        <ul class="nav navbar-nav">
          <li><a href="index.php">Home</a></li>
          <li><a href="page.php?type=aboutus">About Us</a></li>
          <li><a href="bike-listing.php">Bike Listing</a></li>
          <li><a href="page.php?type=faqs">FAQs</a></li>
          <li><a href="contact-us.php">Contact Us</a></li>
        </ul>
      </div>
    </div>
  </nav>
  <!-- Navigation end -->

</header>
