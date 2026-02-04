<?php
// about_us.php
require_once 'header.php';
?>

<div style="max-width: 1000px; margin: 0 auto;">
    <!-- Hero Section -->
    <section class="hero" style="border-radius: 15px; margin-bottom: 3rem;">
        <div class="hero-content">
            <h1>About Help Us</h1>
            <p>Connecting compassion with need, one story at a time</p>
        </div>
    </section>

    <!-- Mission Section -->
    <section style="margin-bottom: 4rem;">
        <div class="card">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: center;">
                <div>
                    <h2>Our Mission</h2>
                    <p>Help Us is a dedicated platform that bridges the gap between Persons with Disabilities (PWDs) and compassionate donors. We believe that everyone deserves access to opportunities for medical care, education, equipment, and livelihood support.</p>
                    <p>Our mission is to create a community where needs are met with empathy, transparency, and efficiency, ensuring that every donation makes a meaningful impact in someone's life.</p>
                </div>
                <div style="text-align: center;">
                    <i class="fas fa-hands-helping" style="font-size: 8rem; color: var(--primary);"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section style="margin-bottom: 4rem;">
        <h2 style="text-align: center; margin-bottom: 3rem;">How Help Us Works</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
            <div class="card" style="text-align: center;">
                <div style="background: var(--primary); color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-weight: bold;">1</div>
                <h3>PWDs Share Their Stories</h3>
                <p>Persons with Disabilities create verified cases sharing their specific needs and stories, whether for medical treatment, educational support, equipment, or livelihood opportunities.</p>
            </div>

            <div class="card" style="text-align: center;">
                <div style="background: var(--primary); color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-weight: bold;">2</div>
                <h3>Cases Are Verified</h3>
                <p>Our team carefully reviews and verifies each case to ensure authenticity and need, providing donors with confidence in their contributions.</p>
            </div>

            <div class="card" style="text-align: center;">
                <div style="background: var(--primary); color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-weight: bold;">3</div>
                <h3>Donors Make Impact</h3>
                <p>Compassionate individuals and organizations browse verified cases and make secure donations to support causes that resonate with them.</p>
            </div>

            <div class="card" style="text-align: center;">
                <div style="background: var(--primary); color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-weight: bold;">4</div>
                <h3>Lives Are Changed</h3>
                <p>Funds are delivered to PWDs, enabling them to access necessary support, while donors receive updates on the impact of their generosity.</p>
            </div>
        </div>
    </section>

    <!-- Impact Stats -->
    <section style="margin-bottom: 4rem;">
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 2rem;">Our Impact</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-number"><?= get_case_count() ?></span>
                    <span class="stat-label">Total Cases</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?= get_user_count('pwd') ?></span>
                    <span class="stat-label">PWDs Supported</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?= get_user_count('donor') ?></span>
                    <span class="stat-label">Active Donors</span>
                </div>
                <div class="stat-card">
                    <span class="stat-number">$<?= number_format(get_total_donations(), 2) ?></span>
                    <span class="stat-label">Total Donations</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Values -->
    <section style="margin-bottom: 4rem;">
        <h2 style="text-align: center; margin-bottom: 3rem;">Our Values</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
            <div class="card">
                <i class="fas fa-shield-alt" style="font-size: 2rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3>Transparency</h3>
                <p>Every case is verified, and every donation is tracked. We believe in complete transparency in how funds are used and the impact they create.</p>
            </div>

            <div class="card">
                <i class="fas fa-heart" style="font-size: 2rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3>Empathy</h3>
                <p>We approach every story with compassion and understanding, ensuring that PWDs are treated with dignity and respect throughout the process.</p>
            </div>

            <div class="card">
                <i class="fas fa-rocket" style="font-size: 2rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3>Efficiency</h3>
                <p>Our platform is designed to quickly connect needs with support, minimizing administrative overhead and maximizing direct impact.</p>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section style="text-align: center; padding: 3rem; background: var(--primary); color: white; border-radius: 15px;">
        <h2 style="margin-bottom: 1rem;">Ready to Make a Difference?</h2>
        <p style="margin-bottom: 2rem; font-size: 1.1rem;">Join our community today and be part of the change.</p>
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="browse_cases.php" class="btn" style="background: white; color: var(--primary);">Browse Cases</a>
            <a href="register.php" class="btn btn-secondary">Become a Donor</a>
            <a href="contact.php" class="btn" style="background: transparent; border: 2px solid white;">Contact Us