<?php
$currentStep = isset($currentStep) ? $currentStep : 1;
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* Wrapper spans full width */
.step-bg-wrapper {
    width: 100%;
    position: relative;
    margin: 30px 0;
    height: 100px;
    overflow: hidden;
}

/* Blurred full-width background */
.step-bg {
    background-image: url('../IMAGES/123-bg.jpg');
    background-size: cover;
    background-position: center;
    filter: blur(10px);
    width: 100%;
    height: 100%;
    position: absolute;
    top: 0;
    left: 0;
    z-index: 1;
}

/* Container for the steps */
.step-container {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 1200px; /* extended width for 4 steps */
    margin: 0 auto;
    height: 100px;
    position: relative;
    z-index: 2;
}

/* Step circles */
.step-number {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background-color: #fff;
    border: 2px solid #ccc;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: #333;
}

.step-number.active {
    background-color: #facc15; /* yellow */
    border-color: #facc15;
    color: #000;
}

/* Longer lines between steps */
.step-line {
    width: 150px;
    height: 2px;
    background-color: #ccc;
    margin: 0 10px;
}

.step-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    width: 120px;
}

.step-label {
    margin-top: 5px;
    font-size: 12px;
    color: black;
    font-weight: 500;
}

.step-label i {
    font-size: 16px;
    margin-right: 5px;
    vertical-align: middle;
}
.step-label {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    flex-direction: row;
}


</style>

<!-- Steps layout -->
<div class="step-bg-wrapper">
    <div class="step-bg"></div>

<div class="step-container">
    <div class="step-item">
        <div class="step-number <?= $currentStep === 1 ? 'active' : '' ?>">1</div>
        <div class="step-label">
            <i class="fas fa-user-graduate"></i> <!-- Student Icon -->
            <div>Select Type of Student</div>
        </div>
    </div>
    <div class="step-line"></div>

    <div class="step-item">
        <div class="step-number <?= $currentStep === 2 ? 'active' : '' ?>">2</div>
        <div class="step-label">
            <i class="fas fa-id-card"></i> <!-- Personal Info Icon -->
            <div>Personal Information</div>
        </div>
    </div>
    <div class="step-line"></div>

    <div class="step-item">
        <div class="step-number <?= $currentStep === 3 ? 'active' : '' ?>">3</div>
        <div class="step-label">
            <i class="fas fa-clipboard-check"></i> <!-- Review Icon -->
            <div>Review Application</div>
        </div>
    </div>
    <div class="step-line"></div>

    <div class="step-item">
        <div class="step-number <?= $currentStep === 4 ? 'active' : '' ?>">4</div>
        <div class="step-label">
            <i class="fas fa-hourglass-half"></i> <!-- Waiting Icon -->
            <div>Waiting for Approval</div>
        </div>
    </div>
</div>


</div>
