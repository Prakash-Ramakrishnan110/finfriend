<?php
include("admin-session-header.php");

$bid = trim((string)($_REQUEST["bid"] ?? ''));
$existingBranch = $bid !== '' ? $db_class->fetchOnePrepared(
    "SELECT branch_id FROM branch WHERE md5(branch_id) = ? AND created_by = 'partner' AND created_by_id = ? LIMIT 1",
    [$bid, (int)$uid]
) : null;
if ($bid !== '' && $existingBranch === null) {
    ff_deny_access($db_class, $utype, (int)$uid, 'Branch belongs to another partner.', 'branch', null);
}
$clientname = '';
$mobileno = '';
$address = '';
$lat = '';
$log = '';
$photo = '';

$clientnameErr = '';
$mobilenoErr = '';
$addressErr = '';
$latErr = '';
$logErr = '';
$fileErr = '';
$formErr = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $bid = trim((string)($_POST["bid"] ?? ''));
    $photo = trim((string)($_POST["photo"] ?? ''));

    if (empty($_POST["clientname"])) {
        $clientnameErr = "Enter the branch name";
    } else {
        $clientname = $validation_class->test_input(trim($_POST["clientname"]));
        if (!preg_match("/^[a-zA-Z0-9\-' .]*$/", $clientname)) {
            $clientnameErr = "Only letters, numbers, spaces, hyphens and dots allowed";
        }
    }

    if (empty($_POST["mobileno"])) {
        $mobilenoErr = "Enter the mobile number";
    } else {
        $mobileno = $validation_class->test_input(trim($_POST["mobileno"]));
        if (!preg_match("/^[0-9]{10}$/", $mobileno)) {
            $mobilenoErr = "Enter a valid 10-digit mobile number";
        }
    }

    if (empty($_POST["address"])) {
        $addressErr = "Enter the address";
    } else {
        $address = $validation_class->test_input(trim($_POST["address"]));
    }

    if (empty($_POST["lat"])) {
        $latErr = "Enter latitude";
    } else {
        $lat = $validation_class->test_input(trim($_POST["lat"]));
    }

    if (empty($_POST["log"])) {
        $logErr = "Enter longitude";
    } else {
        $log = $validation_class->test_input(trim($_POST["log"]));
    }

    $newPhotoPath = $photo;
    if (isset($_FILES['image']) && isset($_FILES['image']['error']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $fileErr = "File upload failed. Please try again.";
        } else {
            $target_dir = "../uploads/";
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            $imageFileType = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
            $check = @getimagesize($_FILES["image"]["tmp_name"]);
            if ($check === false) {
                $fileErr = "File is not a valid image.";
            } elseif ($_FILES["image"]["size"] > 2097152) {
                $fileErr = "Sorry, your file is too large. Max 2MB allowed.";
            } elseif (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $fileErr = "Sorry, only JPG, JPEG, PNG, WEBP & GIF files are allowed.";
            } else {
                $timezone = new DateTimeZone("Asia/Kolkata");
                $date = new DateTime("now", $timezone);
                $filename = $date->format("Y-m-d_H-i-s") . "_" . bin2hex(random_bytes(4)) . "." . $imageFileType;
                $dest = $target_dir . $filename;
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $dest)) {
                    @chmod($dest, 0644);
                    $newPhotoPath = $dest;
                } else {
                    $fileErr = "There was an error saving your uploaded file.";
                }
            }
        }
    }

    if ($clientnameErr === '' && $mobilenoErr === '' && $addressErr === '' && $latErr === '' && $logErr === '' && $fileErr === '') {
        $timezone = new DateTimeZone("Asia/Kolkata");
        $date = new DateTime("now", $timezone);
        $t = $date->format('H:i:s A');
        $d = $date->format("Y/m/d");

        $bidInt = $db_class->resolveHashedId('branch', 'branch_id', $bid);
        $db_class->prepareAndExecute(
            "UPDATE branch SET name = ?, mobileno = ?, address = ?, lat = ?, log = ?, photo = ?, edited_date = ?, edited_time = ?, edited_by = ?, edited_by_id = ? WHERE branch_id = ?",
            [$clientname, $mobileno, $address, $lat, $log, $newPhotoPath, $d, $t, $utype, $uid, $bidInt]
        );

        header("Location: branch.php?status=" . urlencode("Branch updated - " . $clientname));
        exit();
    }
} else {
    $bidInt = $db_class->resolveHashedId('branch', 'branch_id', $bid);
    if ($bidInt > 0) {
        $row = $db_class->fetchOnePrepared(
            "SELECT branch_id, name, mobileno, address, lat, log, photo, active_sts FROM branch WHERE branch_id = ? LIMIT 1",
            [$bidInt]
        );
        if ($row) {
            $clientname = (string)($row['name'] ?? '');
            $mobileno = (string)($row['mobileno'] ?? '');
            $address = (string)($row['address'] ?? '');
            $lat = (string)($row['lat'] ?? '');
            $log = (string)($row['log'] ?? '');
            $photo = (string)($row['photo'] ?? '');
        } else {
            $formErr = "Branch record not found.";
        }
    } else {
        $formErr = "Missing branch identifier.";
    }
}

$photoExists = ($photo !== '' && file_exists($photo));
?>
<!doctype html>
<html lang="en" dir="ltr">
<?php include("header.php"); ?>
<body class="app sidebar-mini ltr light-mode">

    <div id="global-loader">
        <img src="../assets/images/loader.svg" class="loader-img" alt="Loader">
    </div>

    <div class="page">
        <div class="page-main">
            <?php include("topbar.php"); ?>
            <?php include("sidebar.php"); ?>

            <div class="main-content app-content">
                <div class="side-app">
                    <div class="main-container container-fluid">
                        <div class="ff-center-wrap" style="max-width: 820px; margin: 0 auto;">
                            <div class="ff-page-head">
                                <div>
                                    <h1>Edit Branch</h1>
                                    <p>Update branch contact details, geo-coordinates, and photo</p>
                                </div>
                                <a href="branch.php" class="ff-btn ff-btn-outline ff-btn-sm">
                                    <i class="fe fe-arrow-left"></i> Back to Branches
                                </a>
                            </div>

                            <?php if ($formErr !== ''): ?>
                                <div class="ff-state-error mb-3">
                                    <i class="fe fe-alert-circle"></i> <?php echo htmlspecialchars($formErr); ?>
                                </div>
                            <?php endif; ?>

                            <div class="ff-card">
                                <div class="ff-card-header">
                                    <h3 class="ff-card-title">Branch Details</h3>
                                </div>
                                <form method="post" action="edit-branch.php" enctype="multipart/form-data">
                                    <input type="hidden" name="bid" value="<?php echo htmlspecialchars($bid); ?>">
                                    <input type="hidden" name="photo" value="<?php echo htmlspecialchars($photo); ?>">

                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Branch Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="clientname" value="<?php echo htmlspecialchars($clientname); ?>" placeholder="Enter branch name" required>
                                            <?php if ($clientnameErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($clientnameErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Mobile Number <span class="text-danger">*</span></label>
                                            <input type="tel" class="form-control" name="mobileno" maxlength="10" value="<?php echo htmlspecialchars($mobileno); ?>" placeholder="10-digit mobile number" required>
                                            <?php if ($mobilenoErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($mobilenoErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($address); ?>" placeholder="Enter branch address" required>
                                        <?php if ($addressErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($addressErr); ?></span><?php endif; ?>
                                    </div>

                                    <div class="ff-grid-2">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Latitude <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="lat" value="<?php echo htmlspecialchars($lat); ?>" placeholder="e.g. 11.2928344" required>
                                            <?php if ($latErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($latErr); ?></span><?php endif; ?>
                                        </div>

                                        <div class="form-group mb-3">
                                            <label class="form-label fw-semibold">Longitude <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="log" value="<?php echo htmlspecialchars($log); ?>" placeholder="e.g. 77.7274209" required>
                                            <?php if ($logErr !== ''): ?><span class="text-danger small"><?php echo htmlspecialchars($logErr); ?></span><?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold">Branch Photo</label>
                                        <input type="file" class="form-control" name="image" accept="image/*">
                                        <div class="form-text">Optional. Max 2MB (JPG, PNG, WEBP, GIF).</div>
                                        <?php if ($fileErr !== ''): ?><span class="text-danger small d-block mt-1"><?php echo htmlspecialchars($fileErr); ?></span><?php endif; ?>
                                        <?php if ($photoExists): ?>
                                            <div class="mt-2">
                                                <img src="<?php echo htmlspecialchars($photo); ?>" alt="Branch Photo" style="max-width: 140px; max-height: 140px; border-radius: 10px; border: 1px solid var(--ff-border); object-fit: cover;">
                                            </div>
                                        <?php else: ?>
                                            <div class="mt-2 text-muted small"><i class="fe fe-image me-1"></i> No branch photo uploaded yet.</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="branch.php" class="ff-btn ff-btn-outline">Cancel</a>
                                        <button type="submit" class="ff-btn ff-btn-primary">
                                            <i class="fe fe-save"></i> Save Branch
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include("footer.php"); ?>
</body>
</html>
