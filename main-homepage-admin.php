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

// Check if user is admin
$is_admin = false;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT usertype FROM user WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $is_admin = ($user['usertype'] === 'admin');
    }
}

// Load homepage content from database
$content = [];
$sql = "SELECT * FROM homepage_content";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $content[$row['section']] = $row;
    }
}

// Handle content updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin && isset($_POST['section'])) {
    $section = $_POST['section'];
    $title = $_POST['title'] ?? '';
    $content_text = $_POST['content'] ?? '';
    $image_path = $_POST['image_path'] ?? '';
    $link = $_POST['link'] ?? '';

    $sql = "INSERT INTO homepage_content (section, title, content, image_path, link) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE title = VALUES(title), content = VALUES(content), image_path = VALUES(image_path), link = VALUES(link)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("sssss", $section, $title, $content_text, $image_path, $link);
        $result = $stmt->execute();
        if ($result) {
            // Debug: Log the data that was saved
            error_log("Content saved - Section: $section, Title: $title, Content: $content_text");

            // Reload content
            $content = [];
            $result = $conn->query("SELECT * FROM homepage_content");
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $content[$row['section']] = $row;
                }
            }
            echo json_encode(['success' => true, 'message' => 'Content updated successfully', 'debug' => ['section' => $section, 'title' => $title]]);
        } else {
            error_log("Database update failed: " . $stmt->error);
            echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        error_log("Database prepare failed: " . $conn->error);
        echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . $conn->error]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barangay Tandang Sora Services</title>
<link rel="stylesheet" type="text/css" href="hmpg.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.admin-btn {
    background: #007bff;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    margin: 5px;
}
.admin-btn:hover {
    background: #0056b3;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border: 1px solid #888;
    width: 90%;
    max-width: 600px;
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover,
.close:focus {
    color: black;
    text-decoration: none;
}

#edit-form label {
    display: block;
    margin-top: 15px;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
}

#edit-form input[type="text"],
#edit-form textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    box-sizing: border-box;
}

#edit-form textarea {
    resize: vertical;
    min-height: 80px;
}

#edit-form button {
    margin-top: 20px;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 16px;
    transition: background-color 0.3s;
}

#edit-form button:first-of-type {
    background-color: #007bff;
    color: white;
}

#edit-form button:first-of-type:hover {
    background-color: #0056b3;
}

#edit-form button:last-of-type {
    background-color: #6c757d;
    color: white;
    margin-left: 10px;
}

#edit-form button:last-of-type:hover {
    background-color: #545b62;
}
</style>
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
        <h1><?php echo htmlspecialchars($content['hero_title']['title'] ?? 'TANDANG SORA'); ?></h1>
        <p><?php echo htmlspecialchars($content['hero_title']['content'] ?? 'The Tandang Sora Web System makes requesting documents and setting appointments faster and more convenient for residents...'); ?></p>

        <div class="buttons">
            <a href="<?php echo isset($_SESSION['username']) ? ($content['hero_button1']['link'] ?? 'residents-dashboard-page.php') : 'login.php?msg=login_required'; ?>"
               class="btn"><?php echo htmlspecialchars($content['hero_button1']['title'] ?? 'Document Request'); ?></a>

            <a href="<?php echo isset($_SESSION['username']) ? ($content['hero_button2']['link'] ?? 'user_dashboard.php') : 'login.php?msg=login_required'; ?>"
               class="btn"><?php echo htmlspecialchars($content['hero_button2']['title'] ?? 'Manage Your Appointment'); ?></a>
        </div>

        <?php if ($is_admin): ?>
        <div class="admin-edit-buttons" style="margin-top: 20px;">
            <button onclick="editContent('hero_title')" class="btn admin-btn">Edit Hero</button>
            <button onclick="editContent('hero_button1')" class="btn admin-btn">Edit Button 1</button>
            <button onclick="editContent('hero_button2')" class="btn admin-btn">Edit Button 2</button>
        </div>
        <?php endif; ?>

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
            <?php if ($is_admin): ?>
            <button onclick="editContent('infra_title')" class="btn admin-btn" style="margin-top: 10px;">Edit Title</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="infrastracture-grid">
        <div class="infra-card">
            <img src="<?php echo htmlspecialchars($content['infra1_title']['image_path'] ?? 'https://img-cache.oppcdn.com/img/v1.0/s:40167/t:QkxBTksrVEVYVCtIRVJF/p:12/g:tl/o:2.5/a:50/q:90/984x588-vK_hNjcS_V86Q49V.jpg/878x588/445bf8a84dbe7eeefb3098ad99039c16.jpg'); ?>" alt="Tandang Sora Shrine">
            <div class="description">
                <h3><?php echo htmlspecialchars($content['infra1_title']['title'] ?? 'Tandang Sora National Shrine'); ?></h3>
                <p><?php echo htmlspecialchars($content['infra1_title']['content'] ?? 'The Tandang Sora National Shrine, located in Banlat, Quezon City, stands on the former home site of Melchora "Tandang Sora" Aquino, known as the "Mother of the Philippine Revolution." It is famous for commemorating her heroism in sheltering, feeding, and caring for Katipuneros during the revolution against Spanish rule, making it an important historical and patriotic landmark.'); ?></p>
                <?php if ($is_admin): ?>
                <button onclick="editContent('infra1_title')" class="btn admin-btn" style="margin-top: 10px;">Edit</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="infra-card">
            <img src="<?php echo htmlspecialchars($content['infra2_title']['image_path'] ?? 'https://i0.wp.com/www.theurbanroamer.com/wp-content/uploads/2015/11/22699216870_2741cca8df_b.jpg'); ?>" alt="Himalayang Pilipino Memorial Park">
            <div class="description">
                <h3><?php echo htmlspecialchars($content['infra2_title']['title'] ?? 'Himalayang Pilipino Memorial Park'); ?></h3>
                <p><?php echo htmlspecialchars($content['infra2_title']['content'] ?? 'Himlayang Pilipino Memorial Park, situated along Tandang Sora Avenue in Quezon City, is a large memorial park and cemetery that serves as both a resting place for the dead and a site of historical remembrance. It is famous for its monuments and memorials dedicated to Filipino heroes and martyrs, symbolizing the nation\'s struggle, sacrifice, and love of country.'); ?></p>
                <?php if ($is_admin): ?>
                <button onclick="editContent('infra2_title')" class="btn admin-btn" style="margin-top: 10px;">Edit</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="infra-card">
            <img src="<?php echo htmlspecialchars($content['infra3_title']['image_path'] ?? 'https://od2-image-api.abs-cbn.com/prod/editorImage/174002571248520250219-tandang-sora-womens-museum-MD-1.jpg'); ?>" alt="Tandang Sora Women's Museum">
            <div class="description">
                <h3><?php echo htmlspecialchars($content['infra3_title']['title'] ?? 'Tandang Sora Women\'s Museum'); ?></h3>
                <p><?php echo htmlspecialchars($content['infra3_title']['content'] ?? 'The Tandang Sora Women\'s Museum, located near the Tandang Sora Shrine in Quezon City, is a small museum dedicated to preserving the memory of Melchora Aquino and highlighting the role of women in Philippine history. It is famous for its exhibits on Tandang Sora\'s life, her contributions to the 1896 Philippine Revolution, and its promotion of women\'s courage and patriotism.'); ?></p>
                <?php if ($is_admin): ?>
                <button onclick="editContent('infra3_title')" class="btn admin-btn" style="margin-top: 10px;">Edit</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="infra-card">
            <img src="<?php echo htmlspecialchars($content['infra4_title']['image_path'] ?? 'https://lakansining.wordpress.com/wp-content/uploads/2017/07/1987-san-isidro-labrador-parish-church-philand-drive-tandang-sora.jpg'); ?>" alt="San Isidro Labrador Parish">
            <div class="description">
                <h3><?php echo htmlspecialchars($content['infra4_title']['title'] ?? 'San Isidro Labrador Parish'); ?></h3>
                <p><?php echo htmlspecialchars($content['infra4_title']['content'] ?? 'Tandang Sora Avenue in Quezon City is a major thoroughfare that passes through several communities and areas associated with the legacy of Tandang Sora, and along this road stands the San Isidro Labrador Parish. This parish is famous as a vibrant Catholic church that serves as a religious and community center, hosting Masses, fiestas, and sacraments such as baptisms and weddings for residents in the area.'); ?></p>
                <?php if ($is_admin): ?>
                <button onclick="editContent('infra4_title')" class="btn admin-btn" style="margin-top: 10px;">Edit</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="infra-card">
            <img src="<?php echo htmlspecialchars($content['infra5_title']['image_path'] ?? 'https://scontent.fmnl4-2.fna.fbcdn.net/v/t39.30808-6/481692366_1148395527081233_602200572333365298_n.jpg?_nc_cat=101&ccb=1-7&_nc_sid=cc71e4&_nc_eui2=AeEfGl5xTsMZsh8nqV0cVzYnsFeDyeTS_guwV4PJ5NL-C3V3zvJNi4QXfEcpZvv1RWxVjW4rPAx60EdTrMYLhnrv&_nc_ohc=2BSFTo6xJOEQ7kNvwHfUjUN&_nc_oc=AdmGaX9xOmUEf9Y10FuNrgafc0il3y8qKunoE9XJNkXpThz2IGPsv7Yqd4eJ9b3Sn2V0CU_lhGKhcpNLHh1Sna65&_nc_zt=23&_nc_ht=scontent.fmnl4-2.fna&_nc_gid=H09XbOe9zyqxefT2-t__8A&oh=00_AflCq5lnRlz7PvmmXi6gRBN1waHeZNXtZ3eA4jlI5roLPg&oe=693DD9E5'); ?>"  alt="Crossroad Park">
            <div class="description">
                <h3><?php echo htmlspecialchars($content['infra5_title']['title'] ?? 'Crossroad Park'); ?></h3>
                <p><?php echo htmlspecialchars($content['infra5_title']['content'] ?? 'Crossroad Park Mall is a community commercial center that serves nearby residents and commuters. It is known for its convenient mix of shops, eateries, and services, making it a popular stop for daily needs, dining, and casual meetups in the Tandang Sora area.'); ?></p>
                <?php if ($is_admin): ?>
                <button onclick="editContent('infra5_title')" class="btn admin-btn" style="margin-top: 10px;">Edit</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="infra-card">
            <img src="<?php echo htmlspecialchars($content['infra6_title']['image_path'] ?? 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/64/MWSS_Building.jpg/2560px-MWSS_Building.jpg'); ?>" alt="MWSS Administration Building">
            <div class="description">
                <h3><?php echo htmlspecialchars($content['infra6_title']['title'] ?? 'MWSS Administration Building'); ?></h3>
                <p><?php echo htmlspecialchars($content['infra6_title']['content'] ?? 'The MWSS (Metropolitan Waterworks and Sewerage System) Administration Building in Barangay Tandang Sora, Quezon City, serves as one of the key offices for managing water and sewerage services in Metro Manila. An important government facility where administrative and operational functions related to the region\'s water supply are planned and coordinated.'); ?></p>
                <?php if ($is_admin): ?>
                <button onclick="editContent('infra6_title')" class="btn admin-btn" style="margin-top: 10px;">Edit</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script src="details.js"></script>

<script>
const isAdmin = <?php echo json_encode($is_admin); ?>;
</script>

<!-- Modal for editing content -->
<div id="edit-modal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div class="modal-content" style="background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 600px;">
        <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        <h2 id="modal-title">Edit Content</h2>
        <form id="edit-form">
            <input type="hidden" id="edit-section" name="section">
            <label for="edit-title">Title:</label>
            <input type="text" id="edit-title" name="title" style="width: 100%; margin-bottom: 10px;"><br>
            <label for="edit-content">Content:</label>
            <textarea id="edit-content" name="content" style="width: 100%; height: 100px; margin-bottom: 10px;"></textarea><br>
            <label for="edit-image_path">Image Path:</label>
            <input type="text" id="edit-image_path" name="image_path" style="width: 100%; margin-bottom: 10px;"><br>
            <label for="edit-link">Link:</label>
            <input type="text" id="edit-link" name="link" style="width: 100%; margin-bottom: 10px;"><br>
            <button type="button" onclick="saveContent()" style="background: #007bff; color: white; border: none; padding: 10px 20px; cursor: pointer;">Save</button>
            <button type="button" onclick="closeModal()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; cursor: pointer; margin-left: 10px;">Cancel</button>
        </form>
    </div>
</div>

<script>
function editContent(section) {
    if (!isAdmin) return;
    const content = <?php echo json_encode($content); ?>;
    const data = content[section] || {};
    document.getElementById('edit-section').value = section;
    document.getElementById('edit-title').value = data.title || '';
    document.getElementById('edit-content').value = data.content || '';
    document.getElementById('edit-image_path').value = data.image_path || '';
    document.getElementById('edit-link').value = data.link || '';
    document.getElementById('modal-title').textContent = 'Edit ' + section.replace('_', ' ').toUpperCase();
    document.getElementById('edit-modal').style.display = 'block';
}

function closeModal() {
    document.getElementById('edit-modal').style.display = 'none';
}

function saveContent() {
    const formData = new FormData(document.getElementById('edit-form'));
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Content updated successfully');
            location.reload();
        } else {
            alert('Error saving content: ' + (data.message || 'Unknown error'));
            console.error('Save error:', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Network error while saving content. Please try again.');
    });
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('edit-modal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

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
<footer>
    <div class="footer-left">
        <h3>BARANGAY TANDANG SORA</h3>
        116 MINDANAO AVENUE, TANDANG SORA BARANGAY HALL, QUEZON CITY, PHILIPPINES<br>
        HOTLINE: 092953123453<br>
        QUEZON CITY FIRE DISTRICT: 8330-2344 / 8928-8363 / 0968-8834564 / 0977-1099338<br>
        BFP TANDANG SORA SUB STATION: (02) 791-00266<br>
        QUEZON CITY DRRMO: 122 OR 8927-5914<br>
        EMERGENCY HOTLINE: 911

        <div class="footer-icons">
            <img src="img/fb.png">
            <img src="img/x.png">
            <img src="img/ig.png">
        </div>
    </div>

    <div class="footer-center">
        PRIVACY<br>
        USER AGREEMENT<br>
        LEGAL NOTICE<br><br>
        © ALL RIGHTS RESERVED. 2025
    </div>

    <div class="footer-right">
        <img src="img/Quezon_City.png">
        <img src="img/logo.png">
    </div>
</footer>

</body>
</html>
