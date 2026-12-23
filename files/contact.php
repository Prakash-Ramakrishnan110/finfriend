<?php

$errors = [];
$errorMessage = '';


if (!empty($_POST)) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];
    
    if (empty($name)) {
        $errors[] = 'Name is empty';
    }

    if (empty($email)) {
        $errors[] = 'Email is empty';
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email is invalid';
    }

    if (empty($message)) {
        $errors[] = 'Message is empty';
    }


    if (!empty($errors)) {
        $allErrors = join('<br/>', $errors);
        $errorMessage = "<p style='color: red;'>{$allErrors}</p>";
    } else {
        $toEmail = 'daniel@abcinfomedia.in';
        $emailSubject = 'Contact us form from FinFriend  ';
        $headers = ['From' => $email, 'Reply-To' => $email, 'Content-type' => 'text/html; charset=iso-8859-1'];

        $bodyParagraphs = ["Name: {$name}", "Email: {$email}", "Message:", $message];
        $body = join(PHP_EOL, $bodyParagraphs);

        if (mail($toEmail, $emailSubject, $body, $headers)) {
            $errorMessage = "<p style='color: green;'>Mail Sent Successfully</p>";
        } else {
            $errorMessage = "<p style='color: red;'>Oops, something went wrong. Please try again later</p>";
        }
    }
}

?>




<!-- Latest compiled and minified CSS -->
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">

<!-- jQuery library -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<!-- Latest compiled JavaScript -->
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

<div class="container">

<div class="row">
<div class="col-md-12">
<center><img src="logo.jpg"></center>

<section id="content" class="page-content page-cms page-cms-2">

    <center><h3>Contact Us</h3></center>
	
	<?php echo $errorMessage; ?>
  <form action="contact.php" method="post" id="contact-form">
    <p><label>First Name:</label> <input required name="name" type="text" /></p>
    <p><label>Email Address:</label> <input required style="cursor: pointer;" name="email" type="email" /></p>
    <p><label>Message:</label> <textarea  required name="message"></textarea></p>
   
    

    <p><input type="submit" class="btn btn-primary" value="Send" /></p>
</form>
    

    </div>
	</div>
	</div>
      
    

    
      
    

  </section>
