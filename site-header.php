<header class="topbar">
    <a class="brand" href="index.php" aria-label="Bangaiza home">Bangaiza</a>

    <button class="menu-toggle" id="menuToggle" type="button"
            aria-label="Open navigation" aria-expanded="false">☰</button>

    <nav class="navigation" id="navigation" aria-label="Main navigation">
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>" href="index.php">Home</a>
        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'about.php' ? 'active' : ''; ?>" href="about.php">About Us</a>

        <div class="dropdown">
            <button class="nav-link dropdown-button" id="categoryButton" type="button" aria-expanded="false">
                Categories <span class="chevron">⌄</span>
            </button>
            <div class="dropdown-menu" id="categoryMenu">
                <a href="games_sports.php">Games and Sports</a>
                <button type="button" data-category="Music and Art">Music and Art</button>
                <button type="button" data-category="Food and Drink">Food and Drink</button>
                <button type="button" data-category="Grounds">Grounds</button>
            </div>
        </div>

        <a class="login-button" href="login.php">Log In</a>

        <form class="search-form" id="searchForm" role="search">
            <span class="search-icon" aria-hidden="true">⌕</span>
            <input id="siteSearch" type="search" placeholder="Search activities, venues..." aria-label="Search activities and venues">
            <button type="submit" aria-label="Search">Search</button>
        </form>
    </nav>
</header>
