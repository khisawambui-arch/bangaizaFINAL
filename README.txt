BANGAIZA COMPLETE WEBSITE — WITH GAMES AND SPORTS PAGE

Pages:
- index.php: Homepage
- about.php: About Us
- login.php: Updated split-screen login page with Client and Business Owner options
- games_sports.php: Games and Sports activity directory with 10 photo cards

Shared files:
- site-header.php: shared navigation. Games and Sports now links to games_sports.php.
- style.css and script.js: shared site design and interactions.
- games-sports.css and games-sports.js: page-specific design and card preview interaction.

Activity images are in assets/activities/.

INSTALL:
1. Back up your current C:\xampp\htdocs\bangaiza_homepage folder.
2. Extract this ZIP.
3. Copy the contents of bangaiza_full_website into:
   C:\xampp\htdocs\bangaiza_homepage
4. Keep the assets folder and all files inside it.
5. Start Apache in XAMPP.
6. Open http://localhost/bangaiza_homepage/
7. Open Categories and select Games and Sports.

BUSINESS NAMES:
- Furaha Activities is the example provider name supplied by you.
- Other provider names currently begin with "Sample". Replace them with the real businesses that register on Bangaiza.
- Each activity card is a separate provider listing. The same activity can appear more than once with a different provider name.

FUNCTIONALITY:
- Selecting a card opens a detail preview showing the activity and provider.
- The preview is a front-end demonstration. Real venue details, availability and booking requests will be connected to MySQL later.
- Search and other category destinations remain demonstration placeholders.
