<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Digital Market for Farmers</title>
  <link rel="stylesheet" href="style.css">
  <!-- Font Awesome CDN for social/media/icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

  <!-- Navbar -->
 <header>
  <nav class="navbar">
    <div class="logo">🌾 AgriMarket</div>
    <ul class="nav-links">
      <li><a href="#">Home</a></li>
      <li><a href="#">Products</a></li>
      <li><a href="#">Farmers</a></li>
      <li><a href="#">Blog</a></li>
      <li><a href="#">Contact</a></li>
    </ul>
    <div class="auth-buttons">
      <a href="customer_dashboard.php" class="btn dashboard">Dashboard</a>
      <a href="login.php" class="btn">Login</a>
      <a href="signup.php" class="btn signup">Sign Up</a>
    </div>
  </nav>
</header>


  <!-- Hero Banner -->
  <section class="hero">
    <div class="hero-text">
      <h1>Fresh From The Fields</h1>
      <p>Connecting <strong>farmers</strong> to you. Fair prices. Fresh produce. Trusted sources.</p>
      <a href="products.php" class="large-btn btn">Shop Now</a>
    
    </div>
  </section>




  <!-- Slideshow Quotes -->
  <section class="slideshow">
    <div class="slides fade">
      <p>"The farmer buys retail, sells wholesale, pays the freight both ways."</p>
      <h4>- John F. Kennedy</h4>
    </div>
    <div class="slides fade">
      <p>"Agriculture is the most healthful, useful and noble employment of man."</p>
      <h4>- George Washington</h4>
    </div>
    <div class="slides fade">
      <p>"To forget how to dig and tend the soil is to forget ourselves."</p>
      <h4>- Mahatma Gandhi</h4>
    </div>
    <div class="slides fade">
      <p>"Farmers are the backbone of society. Respect the hands that feed you."</p>
      <h4>- Unknown</h4>
    </div>
  </section>


  <!-- Testimonials -->
  <section class="testimonials">
    <h2>What Farmers Say</h2>
    <div class="testimonial-grid">
      <div class="testimonial-card">
        <p>“This platform helped me sell my produce directly and earn more.”</p>
        <h4>- Ramesh, Farmer</h4>
      </div>
      <div class="testimonial-card">
        <p>“AgriMarket connects us with genuine buyers. It changed how I sell my crops.”</p>
        <h4>- Kavitha, Organic Farmer</h4>
      </div>
      <div class="testimonial-card">
        <p>“Fast payments and friendly support—loving the digital experience!”</p>
        <h4>- Suresh, Dairy Farmer</h4>
      </div>
    </div>
  </section>

  <!-- Newsletter -->
  <section class="newsletter">
    <h2>Subscribe to Our Newsletter</h2>
    <p>Get updates on fresh arrivals, offers, and farmer stories directly to your inbox.</p>
    <form>
      <input type="email" placeholder="Enter your email" required>
      <button type="submit">Subscribe</button>
    </form>
  </section>

<div id="feedbackModal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h2>Send Feedback</h2>
    <form class="feedback-form">
      <input type="text" placeholder="Your Name" required>
      <input type="email" placeholder="Your Email" required>
      <textarea placeholder="Your Feedback" required></textarea>
      <button type="submit">Submit</button>
    </form>
    <p id="feedbackMsg" style="color:green; display:none; margin-top:10px;">Thank you for your feedback!</p>
  </div>
</div>
<!-- Stats and Social Media -->
<section class="stats-social">
 
  <div class="social-bar">
    <pre>                        </pre>
    <h2>To develop our family </h2>
    <h1>Contact here</h1>
    <a href="https://facebook.com" target="_blank"><i class="fab fa-facebook fa-lg"></i></a>
    <a href="https://instagram.com" target="_blank"><i class="fab fa-instagram fa-lg"></i></a>
    <a href="https://whatsapp.com" target="_blank"><i class="fab fa-whatsapp fa-lg"></i></a>
    <button class="feedback-btn"><i class="fa fa-comment-dots"></i> Feedback</button>
  </div>
</section>
  <footer>
    <div class="footer-content">
      <p>&copy; 2025 AgriMarket - Digital Market for Farmers</p>
      <p>Made with ❤️ for Farmers</p>
    </div>
  </footer>

  <script>
  // Slideshow logic remains unchanged
  let slideIndex = 0;
  showSlides();
  function showSlides() {
    let slides = document.getElementsByClassName("slides");
    for (let i = 0; i < slides.length; i++) {
      slides[i].style.display = "none";
    }
    slideIndex++;
    if (slideIndex > slides.length) {slideIndex = 1}
    slides[slideIndex-1].style.display = "block";
    setTimeout(showSlides, 4000);
  }

  // Feedback Modal logic
  const modal = document.getElementById("feedbackModal");
  const btn = document.querySelector(".feedback-btn");
  const span = document.querySelector(".close");
  const form = document.querySelector(".feedback-form");
  const msg = document.getElementById("feedbackMsg");

  btn.onclick = function() {
    modal.style.display = "block";
  }
  span.onclick = function() {
    modal.style.display = "none";
    msg.style.display = "none";
    form.style.display = "block";
  }
  window.onclick = function(event) {
    if (event.target == modal) {
      modal.style.display = "none";
      msg.style.display = "none";
      form.style.display = "block";
    }
  }
  form.onsubmit = function(e) {
    e.preventDefault();
    form.style.display = "none";
    msg.style.display = "block";
  }
</script>


</body>
</html>
