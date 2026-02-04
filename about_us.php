<?php
require_once 'functions.php';

$page_title = 'About Us';
include 'header.php';
?>

<section class="about-hero">
    <div class="container">
        <h1>About Help Us</h1>
        <p>Empowering persons with disabilities through community support</p>
    </div>
</section>

<div class="container">
    <div class="about-content">
        <h2 style="margin-bottom: 1rem; font-size: 2rem;">Our Mission</h2>
        <p style="line-height: 1.8; color: #374151; margin-bottom: 2rem;">
            Help Us is dedicated to bridging the gap between persons with disabilities (PWDs) and compassionate donors. 
            We believe that everyone deserves access to essential resources, opportunities, and support regardless of their 
            physical abilities. Our platform facilitates meaningful connections that transform lives and build inclusive communities.
        </p>
        
        <h2 style="margin-bottom: 1rem; font-size: 2rem;">What We Do</h2>
        <p style="line-height: 1.8; color: #374151; margin-bottom: 1rem;">
            We provide a secure, transparent platform where:
        </p>
        <ul style="line-height: 2; color: #374151; margin-bottom: 2rem; margin-left: 2rem;">
            <li>PWDs can share their stories and needs</li>
            <li>Donors can find and support causes that matter to them</li>
            <li>Communities can come together to make real impact</li>
            <li>Progress is tracked and celebrated transparently</li>
        </ul>
        
        <h2 style="margin-bottom: 1rem; font-size: 2rem;">Our Values</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
            <div style="padding: 1.5rem; background: #f9fafb; border-radius: 8px; border-left: 4px solid #3b82f6;">
                <h3 style="margin-bottom: 0.5rem; color: #3b82f6;">💙 Compassion</h3>
                <p style="color: #6b7280;">We believe in the power of human kindness and empathy</p>
            </div>
            <div style="padding: 1.5rem; background: #f9fafb; border-radius: 8px; border-left: 4px solid #10b981;">
                <h3 style="margin-bottom: 0.5rem; color: #10b981;">🔍 Transparency</h3>
                <p style="color: #6b7280;">Every donation is tracked and reported with full accountability</p>
            </div>
            <div style="padding: 1.5rem; background: #f9fafb; border-radius: 8px; border-left: 4px solid #f59e0b;">
                <h3 style="margin-bottom: 0.5rem; color: #f59e0b;">🤝 Inclusion</h3>
                <p style="color: #6b7280;">We champion equal opportunities and accessibility for all</p>
            </div>
            <div style="padding: 1.5rem; background: #f9fafb; border-radius: 8px; border-left: 4px solid #8b5cf6;">
                <h3 style="margin-bottom: 0.5rem; color: #8b5cf6;">🎯 Impact</h3>
                <p style="color: #6b7280;">We focus on creating measurable, lasting change</p>
            </div>
        </div>
    </div>
    
    <div class="about-content">
        <h2 style="margin-bottom: 1rem; font-size: 2rem;">How It Works</h2>
        <div style="display: grid; gap: 2rem;">
            <div style="display: flex; gap: 1.5rem; align-items: start;">
                <div style="min-width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold;">1</div>
                <div>
                    <h3 style="margin-bottom: 0.5rem;">Sign Up</h3>
                    <p style="color: #6b7280; line-height: 1.6;">PWDs and donors create free accounts on our platform with their basic information.</p>
                </div>
            </div>
            
            <div style="display: flex; gap: 1.5rem; align-items: start;">
                <div style="min-width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold;">2</div>
                <div>
                    <h3 style="margin-bottom: 0.5rem;">Share or Discover</h3>
                    <p style="color: #6b7280; line-height: 1.6;">PWDs post their needs and stories. Donors browse cases and find causes they want to support.</p>
                </div>
            </div>
            
            <div style="display: flex; gap: 1.5rem; align-items: start;">
                <div style="min-width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold;">3</div>
                <div>
                    <h3 style="margin-bottom: 0.5rem;">Verification</h3>
                    <p style="color: #6b7280; line-height: 1.6;">Our admin team verifies cases to ensure authenticity and build trust in the community.</p>
                </div>
            </div>
            
            <div style="display: flex; gap: 1.5rem; align-items: start;">
                <div style="min-width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold;">4</div>
                <div>
                    <h3 style="margin-bottom: 0.5rem;">Contribute & Track</h3>
                    <p style="color: #6b7280; line-height: 1.6;">Donors contribute and can track the impact of their donations in real-time.</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="about-content" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white;">
        <h2 style="margin-bottom: 1rem; font-size: 2rem; color: white;">Join Our Community</h2>
        <p style="line-height: 1.8; margin-bottom: 2rem; opacity: 0.95;">
            Whether you're looking for support or want to make a difference, Help Us provides the platform to connect, 
            collaborate, and create positive change. Join thousands of people already making an impact.
        </p>
        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <?php if (!is_logged_in()): ?>
                <a href="register.php" class="btn" style="background: white; color: #3b82f6;">Get Started</a>
                <a href="browse_cases.php" class="btn btn-outline" style="border-color: white; color: white;">Browse Cases</a>
            <?php else: ?>
                <a href="browse_cases.php" class="btn" style="background: white; color: #3b82f6;">Browse Cases</a>
                <?php if (is_pwd()): ?>
                    <a href="create_case.php" class="btn btn-outline" style="border-color: white; color: white;">Create a Case</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
