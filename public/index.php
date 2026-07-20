<?php
$pageTitle = 'Home';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: var(--spacing-3xl) var(--spacing-md);">
    <!-- Hero Section -->
    <div class="text-center" style="margin-bottom: var(--spacing-3xl);">
        <h1 style="font-size: var(--font-size-3xl); margin-bottom: var(--spacing-lg);">
            Smart Farming for a Changing Climate
        </h1>
        <p style="font-size: var(--font-size-lg); color: var(--color-gray-600); max-width: 800px; margin: 0 auto var(--spacing-xl);">
            Get personalized, weather-based agricultural recommendations to protect your crops and increase your yields.
        </p>
        <?php if (!$isLoggedIn): ?>
            <div style="margin-top: var(--spacing-xl);">
                <a href="<?php echo APP_URL; ?>/public/register.php" class="btn btn-primary btn-lg">
                    Get Started Free
                </a>
                <a href="<?php echo APP_URL; ?>/public/about.php" class="btn btn-outline btn-lg" style="margin-left: var(--spacing-md);">
                    Learn More
                </a>
            </div>
        <?php else: ?>
            <div style="margin-top: var(--spacing-xl);">
                <a href="<?php echo APP_URL; ?>/public/dashboard.php" class="btn btn-primary btn-lg">
                    Go to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Features Section -->
    <div class="row" style="margin-bottom: var(--spacing-3xl);">
        <div class="col-4">
            <div class="card">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; margin-bottom: var(--spacing-md);">🌤️</div>
                    <h3>Weather Intelligence</h3>
                    <p class="text-muted">
                        Real-time weather data and 7-day forecasts specific to your farm's location.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; margin-bottom: var(--spacing-md);">🌾</div>
                    <h3>Smart Advisories</h3>
                    <p class="text-muted">
                        Personalized recommendations for irrigation, fertilization, and pest control.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card">
                <div class="card-body text-center">
                    <div style="font-size: 3rem; margin-bottom: var(--spacing-md);">👥</div>
                    <h3>Community Support</h3>
                    <p class="text-muted">
                        Connect with fellow farmers and agricultural experts for advice and support.
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- How It Works Section -->
    <div style="margin-bottom: var(--spacing-3xl);">
        <h2 class="text-center" style="margin-bottom: var(--spacing-xl);">How It Works</h2>
        <div class="row">
            <div class="col-4">
                <div class="card">
                    <div class="card-body">
                        <div class="badge badge-primary" style="margin-bottom: var(--spacing-md);">Step 1</div>
                        <h3>Register Your Farm</h3>
                        <p class="text-muted">
                            Create an account and register your farm with location, crop type, and planting details.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="card">
                    <div class="card-body">
                        <div class="badge badge-primary" style="margin-bottom: var(--spacing-md);">Step 2</div>
                        <h3>Receive Weather Data</h3>
                        <p class="text-muted">
                            Our system automatically fetches weather data for your farm's exact location.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="card">
                    <div class="card-body">
                        <div class="badge badge-primary" style="margin-bottom: var(--spacing-md);">Step 3</div>
                        <h3>Get Smart Advice</h3>
                        <p class="text-muted">
                            Receive personalized recommendations based on your crop's current growth stage.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Section -->
    <div class="card" style="background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%); color: var(--color-white);">
        <div class="card-body">
            <div class="row text-center">
                <div class="col-4">
                    <div style="font-size: var(--font-size-3xl); font-weight: 600;">10,000+</div>
                    <div style="font-size: var(--font-size-lg);">Farmers Supported</div>
                </div>
                <div class="col-4">
                    <div style="font-size: var(--font-size-3xl); font-weight: 600;">50,000+</div>
                    <div style="font-size: var(--font-size-lg);">Advisories Sent</div>
                </div>
                <div class="col-4">
                    <div style="font-size: var(--font-size-3xl); font-weight: 600;">30%</div>
                    <div style="font-size: var(--font-size-lg);">Yield Increase</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- CTA Section -->
    <?php if (!$isLoggedIn): ?>
        <div class="text-center" style="margin-top: var(--spacing-3xl);">
            <h2 style="margin-bottom: var(--spacing-lg);">Ready to Transform Your Farming?</h2>
            <p class="text-muted" style="margin-bottom: var(--spacing-xl);">
                Join thousands of farmers already using climate-smart practices.
            </p>
            <a href="<?php echo APP_URL; ?>/public/register.php" class="btn btn-primary btn-lg">
                Create Free Account
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
