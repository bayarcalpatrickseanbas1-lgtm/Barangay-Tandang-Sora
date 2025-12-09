<?php
session_start();
include('connect.php');

function displayVerificationNote() {
    if (!isset($_SESSION['username'])) {
        echo '<p style="text-align: center; margin-top: 10px; font-size: 14px; color: #FFFFFF;">
                Note: Accessing these services requires a verified account. 
                Please <a href="login.php">log in</a> or <a href="signup.php">sign up</a> if you haven\'t already.
              </p>';
    }
}

// Initialize variables
$firstName = isset($_SESSION['first_name']) ? $_SESSION['first_name'] : '';
$email = isset($_SESSION['user_email']) ? $_SESSION['user_email'] : '';

// Load homepage content from database
$content = [];
$sql = "SELECT * FROM homepage_content";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $content[$row['section']] = $row;
    }
} else {
    // Debug: Show database error
    echo "<!-- Database Error: " . $conn->error . " -->";
}

// Debug: Show loaded content
echo "<!-- Loaded content sections: " . implode(', ', array_keys($content)) . " -->";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barangay Tandang Sora Services</title>
<link rel="stylesheet" type="text/css" href="hmpg.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="bg">
<div class="overlay">

<header class="navbar">
    <div class="logo-section">
        <img src="img/logo.png" alt="Barangay Logo" class="logo">
        <div class="logo-text">
            <p>REPUBLIC OF THE PHILIPPINES</p>
            <p>NATIONAL CAPITAL REGION</p>
            <p>QUEZON CITY</p>
        </div>
    </div>

    <nav class="menu">
        <a href="#hero-section">Home</a>

       <?php if (!isset($_SESSION['username'])): ?>
    <a href="login.php">Login</a>
<?php else: ?>
    <span style="color: white; margin-right: 10px;">
        Welcome, <?php echo ucfirst(htmlspecialchars($_SESSION['first_name'])); ?>
    </span>
    <a href="logout.php">Logout</a>
<?php endif; ?>


        <i class="fa-solid fa-user user-icon"></i>
    </nav>
</header>

<section class="hero" id="hero-section">
    <div class="hero-content">
        <h1><?php echo htmlspecialchars(strip_tags($content['hero_title']['title'] ?? 'TANDANG SORA')); ?></h1>
        <p><?php echo htmlspecialchars($content['hero_title']['content'] ?? 'The Tandang Sora Web System makes requesting documents and setting appointments faster and more convenient for residents...'); ?></p>

        <div class="buttons">
            <a href="<?php echo isset($_SESSION['username']) ? ($content['hero_button1']['link'] ?? 'residents-dashboard-page.php') : 'login.php?msg=login_required'; ?>"
               class="btn"><?php echo htmlspecialchars($content['hero_button1']['title'] ?? 'Document Request'); ?></a>

            <a href="<?php echo isset($_SESSION['username']) ? ($content['hero_button2']['link'] ?? 'user_dashboard.php') : 'login.php?msg=login_required'; ?>"
               class="btn"><?php echo htmlspecialchars($content['hero_button2']['title'] ?? 'Manage Your Appointment'); ?></a>
        </div>

        <?php displayVerificationNote(); ?>
    </div>
</section>
</div>
</div>

<!-- INFRASTRUCTURE -->
<section class="infrastructure">

    <div class="infrasites-banner">
        <div class="infrasites-text">
            <h1><?php echo htmlspecialchars($content['infra_title']['title'] ?? 'Infrastractures and Sites'); ?></h1>
            <p><?php echo htmlspecialchars($content['infra_title']['content'] ?? 'Barangay Tandang Sora, Quezon City, Metro Manila, Philippines'); ?></p>
        </div>
    </div>

    <div class="infrastracture-grid">
        <div class="infra-card">
            <img src="<?php echo htmlspecialchars($content['infra1_title']['image_path'] ?? 'https://img-cache.oppcdn.com/img/v1.0/s:40167/t:QkxBTksrVEVYVCtIRVJF/p:12/g:tl/o:2.5/a:50/q:90/984x588-vK_hNjcS_V86Q49V.jpg/878x588/445bf8a84dbe7eeefb3098ad99039c16.jpg'); ?>" alt="Tandang Sora Shrine">
            <div class="description">
                <h3><?php echo htmlspecialchars($content['infra1_title']['title'] ?? 'Tandang Sora National Shrine'); ?></h3>
                <p><?php echo htmlspecialchars($content['infra1_title']['content'] ?? 'The Tandang Sora National Shrine, located in Banlat, Quezon City, stands on the former home site of Melchora "Tandang Sora" Aquino, known as the "Mother of the Philippine Revolution." It is famous for commemorating her heroism in sheltering, feeding, and caring for Katipuneros during the revolution against Spanish rule, making it an important historical and patriotic landmark.'); ?></p>
            </div>
        </div>

        <div class="infra-card">
            <img src="https://i0.wp.com/www.theurbanroamer.com/wp-content/uploads/2015/11/22699216870_2741cca8df_b.jpg" alt="Himalayang Pilipino Memorial Park">
            <div class="description">
                <h3>Himalayang Pilipino Memorial Park</h3>
                <p>Himlayang Pilipino Memorial Park, situated along Tandang Sora Avenue in Quezon City, is a large memorial park and cemetery that serves as both a resting place for the dead and a site of historical remembrance. 
                    It is famous for its monuments and memorials dedicated to Filipino heroes and martyrs, symbolizing the nation’s struggle, sacrifice, and love of country.</p>
            </div>  
        </div>

        <div class="infra-card">
            <img src="https://od2-image-api.abs-cbn.com/prod/editorImage/174002571248520250219-tandang-sora-womens-museum-MD-1.jpg" alt="Tandang Sora Women's Museum">
            <div class="description">
                <h3>Tandang Sora Women's Museum</h3>
                <p>The Tandang Sora Women’s Museum, located near the Tandang Sora Shrine in Quezon City, is a small museum dedicated to preserving the memory of Melchora Aquino and highlighting the role of women in Philippine history. 
                    It is famous for its exhibits on Tandang Sora’s life, her contributions to the 1896 Philippine Revolution, and its promotion of women’s courage and patriotism.</p>
            </div>
        </div>

        <div class="infra-card">
            <img src="https://lakansining.wordpress.com/wp-content/uploads/2017/07/1987-san-isidro-labrador-parish-church-philand-drive-tandang-sora.jpg" alt="San Isidro Labrador Parish">
            <div class="description">
                <h3>San Isidro Labrador Parish</h3>
                <p>Tandang Sora Avenue in Quezon City is a major thoroughfare that passes through several communities and areas associated with the legacy of Tandang Sora, and along this road stands the San Isidro Labrador Parish. 
                    This parish is famous as a vibrant Catholic church that serves as a religious and community center, hosting Masses, fiestas, and sacraments such as baptisms and weddings for residents in the area.</p>
            </div>
        </div>

        <div class="infra-card">
            <img src="https://scontent.fmnl4-2.fna.fbcdn.net/v/t39.30808-6/481692366_1148395527081233_602200572333365298_n.jpg?_nc_cat=101&ccb=1-7&_nc_sid=cc71e4&_nc_eui2=AeEfGl5xTsMZsh8nqV0cVzYnsFeDyeTS_guwV4PJ5NL-C3V3zvJNi4QXfEcpZvv1RWxVjW4rPAx60EdTrMYLhnrv&_nc_ohc=2BSFTo6xJOEQ7kNvwHfUjUN&_nc_oc=AdmGaX9xOmUEf9Y10FuNrgafc0il3y8qKunoE9XJNkXpThz2IGPsv7Yqd4eJ9b3Sn2V0CU_lhGKhcpNLHh1Sna65&_nc_zt=23&_nc_ht=scontent.fmnl4-2.fna&_nc_gid=H09XbOe9zyqxefT2-t__8A&oh=00_AflCq5lnRlz7PvmmXi6gRBN1waHeZNXtZ3eA4jlI5roLPg&oe=693DD9E5"  alt="Crossroad Park">
            <div class="description">
                <h3>Crossroad Park</h3>
                <p>Crossroad Park Mall is a community commercial center that serves nearby residents and commuters. 
                    It is known for its convenient mix of shops, eateries, and services, making it a popular stop for daily needs, dining, and casual meetups in the Tandang Sora area.</p>
            </div>
        </div>

        <div class="infra-card">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/6/64/MWSS_Building.jpg/2560px-MWSS_Building.jpg" alt="MWSS Administration Building">
            <div class="description">
                <h3>MWSS Administration Building</h3>
                <p>The MWSS (Metropolitan Waterworks and Sewerage System) Administration Building in Barangay Tandang Sora, Quezon City, serves as one of the key offices for managing water and sewerage services in Metro Manila. 
                    An important government facility where administrative and operational functions related to the region’s water supply are planned and coordinated.</p>
            </div>
        </div>
    </div>
</section>

<script src="details.js"></script>

<div class="second-bg">
<div class="container">
<!-- BARANGAY DETAILS -->
   
<section class="details">
    <header class="header">
        <h1>Barangay Information</h1>
        <p>Official Record - Barangay Tandang Sora</p>
    </header>

    <div class="grid"> 
        <div class="col">
            <div class="card">
                <div class="card-header">
                    <h3><i class='bx bxs-user-badge'></i> Barangay Officials</h3>
                    <button id="add-official-btn" class="btn-icon admin-only"><i class='bx bx-plus'></i></button>
                </div>
                
                <div id="officials-list" class="list">
                </div>
                
                <div id="add-official-form" class="form-box hidden">
                    <h4>Add Official</h4>
                    <input type="text" id="new-role" placeholder="Position (e.g. Kagawad)">
                    <input type="text" id="new-name" placeholder="Full Name & Committee">
                    <div class="actions">
                        <button id="save-off-btn" class="btn primary">Save</button>
                        <button id="cancel-off-btn" class="btn ghost">Cancel</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card">
                <div class="card-header">
                    <h3><i class='bx bxs-info-circle'></i> Contact & Location</h3>
                    <button id="edit-info-btn" class="btn-icon admin-only"><i class='bx bxs-edit'></i></button>
                </div>
                
                <div id="info-display">
                    <div class="info-group">
                        <label>Address</label>
                        <div id="val-address" class="val"></div>
                    </div>
                    <div class="info-group">
                        <label>Contact Number</label>
                        <div id="val-contact" class="val">Loading...</div>
                    </div>
                    <div class="info-group">
                        <label>Email Address</label>
                        <div id="val-email" class="val">Loading...</div>
                    </div>
                    <div class="info-group">
                        <label>Office Hours</label>
                        <div id="val-hours" class="val">Loading...</div>
                    </div>
                </div>

                <div id="edit-info-form" class="form-box hidden">
                    <label>Address</label><input type="text" id="edit-address">
                    <label>Contact</label><input type="text" id="edit-contact">
                    <label>Email</label><input type="text" id="edit-email">
                    <label>Hours</label><input type="text" id="edit-hours">
                    <div class="actions">
                        <button id="save-info-btn" class="btn primary">Save Changes</button>
                        <button id="cancel-info-btn" class="btn ghost">Cancel</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
</div>
</div>

<!-- FOOTER -->
<footer style="text-align: justify;">
    <div class="footer-left">
        <h3>BARANGAY TANDANG SORA</h3>
        116 MINDANAO AVENUE, TANDANG SORA BARANGAY HALL, QUEZON CITY, PHILIPPINES<br>
        HOTLINE: 092953123453<br>
        QUEZON CITY FIRE DISTRICT: 8330-2344 / 8928-8363 / 0968-8834564 / 0977-1099338<br>
        BFP TANDANG SORA SUB STATION: (02) 791-00266<br>
        QUEZON CITY DRRMO: 122 OR 8927-5914<br>
        EMERGENCY HOTLINE: 911

        <div class="footer-icons">
            <a href="https://www.facebook.com/BarangayTandangSoraDistrict6" target="_blank">
                <img src="img/fb.png" alt="Facebook Page">
            </a>
        </div>
    </div>

    <div class="footer-right">
        <img src="img/Quezon_City.png">
        <img src="img/logo.png">
    </div>
</footer>

</body>
</html>
