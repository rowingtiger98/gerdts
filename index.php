<?php
/**
 * index.php - the public front page. Sells the service to prospective clients and
 * points existing clients to the log in. All copy here is a first draft to replace.
 */
require_once __DIR__ . '/includes/bootstrap.php';

page_start('Investment outlook for every property', ['public' => true, 'nav' => 'home', 'body_class' => 'home']);
?>
<section class="hero">
    <div class="wrap hero-grid">
        <div>
            <span class="eyebrow">Property investment analysis</span>
            <h1>Know what a property will <em>earn</em> before you make an offer.</h1>
            <p class="lede">Gerdts turns a property's numbers into a clear investment outlook: cash flow, returns and risk, side by side, for residential and commercial deals.</p>
            <div class="hero-actions">
                <a href="request_access.php" class="btn btn-primary btn-lg">Request access</a>
                <a href="login.php" class="btn btn-outline btn-lg">Client log in</a>
            </div>
            <p class="hero-note">Every request is reviewed personally.</p>
        </div>

        <div class="sample" aria-label="Example evaluation">
            <span class="sample-tag">Example</span>
            <div class="sample-head">
                <div>
                    <strong>Fourplex on Elm Street</strong>
                    <span>2–4 unit residential</span>
                </div>
                <span class="badge badge-green">Strong outlook</span>
            </div>
            <dl class="sample-metrics">
                <div><dt>Cap rate</dt><dd>7.4%</dd></div>
                <div><dt>Cash-on-cash</dt><dd>9.1%</dd></div>
                <div><dt>Monthly cash flow</dt><dd>$1,280</dd></div>
                <div><dt>Debt coverage</dt><dd>1.38×</dd></div>
            </dl>
            <div class="sample-chart">
                <div class="sample-chart-label"><span>Projected equity</span><span>10 years</span></div>
                <div class="bars" aria-hidden="true">
                    <span style="height:22%"></span><span style="height:28%"></span><span style="height:34%"></span>
                    <span style="height:40%"></span><span style="height:47%"></span><span style="height:54%"></span>
                    <span style="height:62%"></span><span style="height:71%"></span><span style="height:80%"></span>
                    <span class="hi" style="height:92%"></span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="features">
    <div class="wrap">
        <div class="section-head">
            <span class="eyebrow">Why Gerdts</span>
            <h2>The analysis a seasoned investor would run, every time.</h2>
            <p>Stop rebuilding spreadsheets for every deal. Enter the property once and get a consistent, thorough read on whether it's worth your money.</p>
        </div>
        <div class="features">
            <div class="card feature">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V9l7-5 7 5v12"/><path d="M9 21v-6h6v6"/></svg>
                </div>
                <h3>Residential and commercial</h3>
                <p>Single-family homes to multifamily, retail, office and industrial. One tool for every property you're considering.</p>
            </div>
            <div class="card feature">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/></svg>
                </div>
                <h3>A clear investment outlook</h3>
                <p>Income, expenses, financing and long-term growth come together in a single picture you can act on.</p>
            </div>
            <div class="card feature">
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18"/><path d="M8 14h8"/></svg>
                </div>
                <h3>Every deal, saved</h3>
                <p>Each property you research is kept in your account, so you can compare options and come back to them any time.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section-alt" id="how">
    <div class="wrap">
        <div class="section-head">
            <span class="eyebrow">How it works</span>
            <h2>From listing to decision in three steps.</h2>
        </div>
        <div class="steps">
            <div class="step">
                <h3>Start an evaluation</h3>
                <p>Name the property and pick its type, from a single-family rental to a strip center.</p>
            </div>
            <div class="step">
                <h3>Enter the numbers</h3>
                <p>Purchase price, rents, expenses and financing. Gerdts handles the math.</p>
            </div>
            <div class="step">
                <h3>Read the outlook</h3>
                <p>See the returns and risks laid out clearly, then decide with confidence.</p>
            </div>
        </div>
        <div class="types" aria-label="Property types">
            <?php foreach (PROPERTY_TYPES as $types) { foreach ($types as $label) { ?>
            <span><?= e($label) ?></span>
            <?php } } ?>
        </div>
    </div>
</section>

<section class="section" id="access">
    <div class="wrap">
        <div class="cta">
            <div>
                <h2>Ready to evaluate your next property?</h2>
                <p>Request access and we'll review it personally. Once you're approved, you'll get an email to set up your account.</p>
            </div>
            <a class="btn btn-light btn-lg" href="request_access.php">Request access</a>
        </div>
    </div>
</section>
<?php page_end();
