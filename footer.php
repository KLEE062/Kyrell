    </main>
    
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Help Us</h3>
                    <p>A platform connecting persons with disabilities (PWDs) to donors who want to make a difference in their lives.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="browse_cases.php">Browse Cases</a></li>
                        <li><a href="about_us.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Get Started</h3>
                    <ul>
                        <?php if (!is_logged_in()): ?>
                            <li><a href="register.php">Register as PWD</a></li>
                            <li><a href="register.php">Register as Donor</a></li>
                            <li><a href="login.php">Login</a></li>
                        <?php else: ?>
                            <li><a href="profile.php">My Profile</a></li>
                            <?php if (is_pwd()): ?>
                                <li><a href="create_case.php">Create a Case</a></li>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <ul>
                        <li>📧 info@helpus.org</li>
                        <li>📞 +256 700 000 000</li>
                        <li>📍 Kampala, Uganda</li>
                    </ul>
                    <div class="social-links">
                        <a href="#" class="social-link btn-gradient-blue">Facebook</a>
                        <a href="#" class="social-link btn-gradient-green">Twitter</a>
                        <a href="#" class="social-link">Instagram</a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Help Us Platform. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="script.js"></script>
</body>
</html>
