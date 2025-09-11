<?php
// Get user profile photo
$profile_photo = '';
try {
    $photo_stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = ?");
    $photo_stmt->execute([$_SESSION['user_id']]);
    $photo_result = $photo_stmt->fetch(PDO::FETCH_ASSOC);
    if ($photo_result && !empty($photo_result['profile_photo'])) {
        $profile_photo = '../../uploads/profile_photos/' . $photo_result['profile_photo'];
    }
} catch (PDOException $e) {
    // Use default if database error
}
?>

<div class="top-bar">
    <div class="top-bar-content">
        <div class="top-bar-left">
            <div class="exam-status">
                <div class="status-indicator">
                    <div class="robot-selector">
                        <div class="thinking-bubble">
                            <div class="thought-dot"></div>
                            <div class="thought-dot"></div>
                            <div class="thought-dot"></div>
                        </div>
                        <div class="robot">
                            <div class="robot-body">🤖</div>
                            <div class="robot-limbs">
                                <div class="robot-arm left-arm"></div>
                                <div class="robot-arm right-arm"></div>
                                <div class="robot-leg left-leg"></div>
                                <div class="robot-leg right-leg"></div>
                            </div>
                            <div class="annoyance-indicators">
                                <div class="annoyance-dot"></div>
                                <div class="annoyance-dot"></div>
                                <div class="annoyance-dot"></div>
                            </div>
                        </div>
                        <div class="annoying-robot">
                            <div class="annoying-body">🤖</div>
                            <div class="annoying-limbs">
                                <div class="annoying-arm left-annoying-arm"></div>
                                <div class="annoying-arm right-annoying-arm"></div>
                                <div class="annoying-leg left-annoying-leg"></div>
                                <div class="annoying-leg right-annoying-leg"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="top-bar-right">
            <div class="profile-attack-zone">
                <div class="attacking-robot">
                    <div class="robot-speech-bubble">
                        <div class="speech-text">Get out of my way bitch!</div>
                        <div class="speech-arrow"></div>
                    </div>
                    <div class="attacker-body">🤖</div>
                    <div class="attacker-limbs">
                        <div class="attacker-arm left-attacker-arm"></div>
                        <div class="attacker-arm right-attacker-arm"></div>
                        <div class="attacker-leg left-attacker-leg"></div>
                        <div class="attacker-leg right-attacker-leg"></div>
                    </div>
                    <div class="robot-gun">
                        <div class="gun-barrel"></div>
                        <div class="laser-beam"></div>
                        <div class="muzzle-flash"></div>
                        <div class="explosion-effect">
                            <div class="explosion-ring"></div>
                            <div class="explosion-ring"></div>
                            <div class="explosion-ring"></div>
                        </div>
                    </div>
                </div>
                <div class="top-profile">
                    <?php if (!empty($profile_photo) && file_exists($profile_photo)): ?>
                        <img src="<?php echo htmlspecialchars($profile_photo); ?>" alt="Profile" class="profile-img">
                    <?php else: ?>
                        <div class="profile-fallback">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.top-bar {
    position: fixed;
    top: 0;
    left: var(--sidebar-width);
    right: 0;
    background: #ffffff;
    border-bottom: 1px solid #e5e7eb;
    padding: 15px 30px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    z-index: 1000;
    height: 70px;
    display: flex;
    align-items: center;
}

.top-bar-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
}

.top-bar-left {
    flex: 1;
}

.top-bar-right {
    display: flex;
    align-items: center;
}

.profile-attack-zone {
    display: flex;
    align-items: center;
    gap: 10px;
    position: relative;
}

.top-profile {
    display: flex;
    align-items: center;
    position: relative;
    z-index: 2;
}

.attacking-robot {
    position: relative;
    width: 24px;
    height: 24px;
    animation: robotAttack 4s infinite ease-in-out;
    transform-style: preserve-3d;
    z-index: 1;
}

.attacker-body {
    width: 24px;
    height: 24px;
    background: linear-gradient(45deg, #e74c3c, #c0392b);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    box-shadow: 0 3px 6px rgba(231, 76, 60, 0.4);
    border: 2px solid white;
    position: relative;
    z-index: 2;
}

.attacker-body::before {
    content: '';
    position: absolute;
    width: 3px;
    height: 3px;
    background: #f39c12;
    border-radius: 50%;
    top: 5px;
    right: 5px;
    animation: attackerBlink 1.5s infinite;
}

.attacker-limbs {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.attacker-arm, .attacker-leg {
    position: absolute;
    background: #c0392b;
    border-radius: 1px;
}

.attacker-arm {
    width: 2px;
    height: 6px;
    top: 6px;
}

.attacker-leg {
    width: 2px;
    height: 4px;
    bottom: -1px;
}

.left-attacker-arm {
    left: 1px;
    animation: leftAttackerArmSwing 2s infinite ease-in-out;
}

.right-attacker-arm {
    right: 1px;
    animation: rightAttackerArmSwing 2s infinite ease-in-out;
}

.left-attacker-leg {
    left: 6px;
    animation: leftAttackerLegSwing 2s infinite ease-in-out;
}

.right-attacker-leg {
    right: 6px;
    animation: rightAttackerLegSwing 2s infinite ease-in-out;
}

.robot-gun {
    position: absolute;
    top: 8px;
    right: -8px;
    z-index: 3;
}

.gun-barrel {
    width: 8px;
    height: 2px;
    background: #34495e;
    border-radius: 1px;
    animation: gunAim 4s infinite ease-in-out;
}

.laser-beam {
    position: absolute;
    top: 0.5px;
    right: -15px;
    width: 12px;
    height: 1px;
    background: linear-gradient(90deg, #ff4757, transparent);
    border-radius: 0.5px;
    animation: laserShoot 4s infinite ease-in-out;
    opacity: 0;
}

.profile-img {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #2EB62C;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.profile-fallback {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: #2EB62C;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 3px solid #2EB62C;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.profile-fallback i {
    color: white;
    font-size: 20px;
}

.profile-attack-zone {
    display: flex;
    align-items: center;
    gap: 10px;
    position: relative;
}

.attacking-robot {
    position: relative;
    width: 40px;
    height: 40px;
    animation: robotAttack 4s infinite ease-in-out;
    transform-style: preserve-3d;
    z-index: 5;
}

.attacker-body {
    width: 40px;
    height: 40px;
    background: linear-gradient(45deg, #ff4757, #c44569);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    box-shadow: 0 5px 10px rgba(255, 71, 87, 0.6);
    border: 3px solid white;
    position: relative;
    z-index: 2;
    transform: rotateY(0deg);
}

.attacker-body::before {
    content: '';
    position: absolute;
    width: 5px;
    height: 5px;
    background: #ff6b6b;
    border-radius: 50%;
    top: 8px;
    right: 8px;
    animation: attackerBlink 1s infinite;
}

.attacker-limbs {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.attacker-arm, .attacker-leg {
    position: absolute;
    background: #c44569;
    border-radius: 2px;
}

.attacker-arm {
    width: 4px;
    height: 10px;
    top: 10px;
}

.attacker-leg {
    width: 4px;
    height: 8px;
    bottom: -2px;
}

.left-attacker-arm {
    left: 1px;
    animation: leftAttackerArmSwing 2s infinite ease-in-out;
}

.right-attacker-arm {
    right: 1px;
    animation: rightAttackerArmSwing 2s infinite ease-in-out;
}

.left-attacker-leg {
    left: 6px;
    animation: leftAttackerLegSwing 2s infinite ease-in-out;
}

.right-attacker-leg {
    right: 6px;
    animation: rightAttackerLegSwing 2s infinite ease-in-out;
}

.robot-gun {
    position: absolute;
    top: 12px;
    right: -12px;
    z-index: 3;
}

.gun-barrel {
    width: 12px;
    height: 3px;
    background: #2c2c54;
    border-radius: 2px;
    animation: gunAim 4s infinite ease-in-out;
    transform-origin: left center;
}

.laser-beam {
    position: absolute;
    top: 50%;
    right: -20px;
    width: 25px;
    height: 4px;
    background: linear-gradient(90deg, #ff4757, #ff6b6b, #ffa502, transparent);
    border-radius: 2px;
    animation: laserShoot 4s infinite ease-in-out;
    transform: translateY(-50%);
    box-shadow: 0 0 8px #ff4757, 0 0 16px #ff6b6b;
}

.muzzle-flash {
    position: absolute;
    top: 50%;
    right: -8px;
    width: 8px;
    height: 8px;
    background: radial-gradient(circle, #ffa502, #ff6b6b, transparent);
    border-radius: 50%;
    animation: muzzleFlash 4s infinite ease-in-out;
    transform: translateY(-50%);
    z-index: 4;
}

.explosion-effect {
    position: absolute;
    top: 50%;
    right: -25px;
    width: 20px;
    height: 20px;
    transform: translateY(-50%);
    z-index: 3;
}

.explosion-ring {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0px;
    height: 0px;
    border: 2px solid #ff4757;
    border-radius: 50%;
    transform: translate(-50%, -50%);
    animation: explosionBlast 4s infinite ease-in-out;
}

.explosion-ring:nth-child(1) { animation-delay: 0s; }
.explosion-ring:nth-child(2) { animation-delay: 0.1s; }
.explosion-ring:nth-child(3) { animation-delay: 0.2s; }

.robot-speech-bubble {
    position: absolute;
    top: 50%;
    left: -180px;
    transform: translateY(-50%);
    z-index: 10;
    animation: speechBubble 4s infinite ease-in-out;
}

.speech-text {
    background: #ffffff;
    color: #2c2c54;
    padding: 8px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    border: 3px solid #ff4757;
    position: relative;
    animation: textShake 0.5s infinite ease-in-out;
    min-width: 120px;
    text-align: center;
}

.speech-arrow {
    position: absolute;
    top: 50%;
    right: -8px;
    transform: translateY(-50%);
    width: 0;
    height: 0;
    border-top: 8px solid transparent;
    border-bottom: 8px solid transparent;
    border-left: 8px solid #ff4757;
}

.speech-arrow::after {
    content: '';
    position: absolute;
    top: 50%;
    right: 3px;
    transform: translateY(-50%);
    width: 0;
    height: 0;
    border-top: 5px solid transparent;
    border-bottom: 5px solid transparent;
    border-left: 5px solid #ffffff;
}

/* Adjust main content to account for fixed top bar */
.main-content {
    margin-top: 70px !important;
}

/* 3D Processing Animation */
.exam-status {
    display: flex;
    align-items: center;
}

.status-indicator {
    display: flex;
    align-items: center;
}


.robot-selector {
    position: relative;
    z-index: 10;
    display: flex;
    align-items: center;
    gap: 8px;
}

.thinking-bubble {
    position: relative;
    display: flex;
    gap: 2px;
}

.thought-dot {
    width: 4px;
    height: 4px;
    background: #4a90e2;
    border-radius: 50%;
    animation: thinkingPulse 1.5s infinite ease-in-out;
}

.thought-dot:nth-child(1) { animation-delay: 0s; }
.thought-dot:nth-child(2) { animation-delay: 0.3s; }
.thought-dot:nth-child(3) { animation-delay: 0.6s; }

.robot {
    position: relative;
    width: 28px;
    height: 28px;
    animation: robotWalk 2s infinite ease-in-out;
    transform-style: preserve-3d;
}

.robot-body {
    width: 28px;
    height: 28px;
    background: linear-gradient(45deg, #4a90e2, #357abd);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    box-shadow: 0 4px 8px rgba(74, 144, 226, 0.4);
    border: 2px solid white;
    position: relative;
    z-index: 2;
}

.robot-body::before {
    content: '';
    position: absolute;
    width: 4px;
    height: 4px;
    background: #ff6b6b;
    border-radius: 50%;
    top: 6px;
    right: 6px;
    animation: robotBlink 2s infinite, robotAnnoyed 3s infinite;
}

.annoyance-indicators {
    position: absolute;
    top: -8px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 2px;
    z-index: 3;
}

.annoyance-dot {
    width: 3px;
    height: 3px;
    background: #ff4757;
    border-radius: 50%;
    animation: annoyancePulse 1s infinite ease-in-out;
}

.annoyance-dot:nth-child(1) { animation-delay: 0s; }
.annoyance-dot:nth-child(2) { animation-delay: 0.2s; }
.annoyance-dot:nth-child(3) { animation-delay: 0.4s; }

.robot-limbs {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.robot-arm, .robot-leg {
    position: absolute;
    background: #357abd;
    border-radius: 2px;
}

.robot-arm {
    width: 3px;
    height: 8px;
    top: 8px;
}

.robot-leg {
    width: 3px;
    height: 6px;
    bottom: -2px;
}

.left-arm {
    left: 2px;
    animation: leftArmSwing 2s infinite ease-in-out;
}

.right-arm {
    right: 2px;
    animation: rightArmSwing 2s infinite ease-in-out;
}

.left-leg {
    left: 8px;
    animation: leftLegSwing 2s infinite ease-in-out;
}

.right-leg {
    right: 8px;
    animation: rightLegSwing 2s infinite ease-in-out;
}

.annoying-robot {
    position: relative;
    width: 20px;
    height: 20px;
    animation: annoyingFollow 2s infinite ease-in-out;
    transform-style: preserve-3d;
    margin-left: 5px;
}

.annoying-body {
    width: 20px;
    height: 20px;
    background: linear-gradient(45deg, #ff6b6b, #e74c3c);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    box-shadow: 0 2px 6px rgba(255, 107, 107, 0.4);
    border: 2px solid white;
    position: relative;
    z-index: 2;
}

.annoying-body::before {
    content: '';
    position: absolute;
    width: 3px;
    height: 3px;
    background: #f39c12;
    border-radius: 50%;
    top: 4px;
    right: 4px;
    animation: annoyingBlink 1.5s infinite;
}

.annoying-limbs {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.annoying-arm, .annoying-leg {
    position: absolute;
    background: #e74c3c;
    border-radius: 1px;
}

.annoying-arm {
    width: 2px;
    height: 6px;
    top: 6px;
}

.annoying-leg {
    width: 2px;
    height: 4px;
    bottom: -1px;
}

.left-annoying-arm {
    left: 1px;
    animation: leftAnnoyingArmSwing 1.5s infinite ease-in-out;
}

.right-annoying-arm {
    right: 1px;
    animation: rightAnnoyingArmSwing 1.5s infinite ease-in-out;
}

.left-annoying-leg {
    left: 6px;
    animation: leftAnnoyingLegSwing 1.5s infinite ease-in-out;
}

.right-annoying-leg {
    right: 6px;
    animation: rightAnnoyingLegSwing 1.5s infinite ease-in-out;
}



@keyframes robotWalk {
    0% {
        transform: translateX(-20px) translateY(0px);
        opacity: 0.6;
    }
    25% {
        transform: translateX(0px) translateY(-3px);
        opacity: 1;
    }
    50% {
        transform: translateX(20px) translateY(0px);
        opacity: 0.9;
    }
    75% {
        transform: translateX(40px) translateY(-3px);
        opacity: 0.7;
    }
    100% {
        transform: translateX(60px) translateY(0px);
        opacity: 0.5;
    }
}

@keyframes robotAnnoyed {
    0%, 70% {
        background: #ff6b6b;
    }
    75%, 85% {
        background: #ff4757;
    }
    90%, 100% {
        background: #ff6b6b;
    }
}

@keyframes annoyancePulse {
    0% {
        transform: scale(0.5);
        opacity: 0.3;
    }
    50% {
        transform: scale(1.5);
        opacity: 1;
    }
    100% {
        transform: scale(0.5);
        opacity: 0.3;
    }
}

@keyframes leftArmSwing {
    0% { transform: rotate(-15deg); }
    50% { transform: rotate(15deg); }
    100% { transform: rotate(-15deg); }
}

@keyframes rightArmSwing {
    0% { transform: rotate(15deg); }
    50% { transform: rotate(-15deg); }
    100% { transform: rotate(15deg); }
}

@keyframes leftLegSwing {
    0% { transform: rotate(-10deg); }
    50% { transform: rotate(10deg); }
    100% { transform: rotate(-10deg); }
}

@keyframes rightLegSwing {
    0% { transform: rotate(10deg); }
    50% { transform: rotate(-10deg); }
    100% { transform: rotate(10deg); }
}

@keyframes annoyingFollow {
    0% {
        transform: translateX(-15px) translateY(2px) scale(0.8);
        opacity: 0.7;
    }
    25% {
        transform: translateX(5px) translateY(-1px) scale(1);
        opacity: 1;
    }
    50% {
        transform: translateX(25px) translateY(2px) scale(0.9);
        opacity: 0.8;
    }
    75% {
        transform: translateX(45px) translateY(-1px) scale(1.1);
        opacity: 0.9;
    }
    100% {
        transform: translateX(65px) translateY(2px) scale(0.8);
        opacity: 0.6;
    }
}

@keyframes leftAnnoyingArmSwing {
    0% { transform: rotate(-20deg); }
    50% { transform: rotate(20deg); }
    100% { transform: rotate(-20deg); }
}

@keyframes rightAnnoyingArmSwing {
    0% { transform: rotate(20deg); }
    50% { transform: rotate(-20deg); }
    100% { transform: rotate(20deg); }
}

@keyframes leftAnnoyingLegSwing {
    0% { transform: rotate(-15deg); }
    50% { transform: rotate(15deg); }
    100% { transform: rotate(-15deg); }
}

@keyframes rightAnnoyingLegSwing {
    0% { transform: rotate(15deg); }
    50% { transform: rotate(-15deg); }
    100% { transform: rotate(15deg); }
}

@keyframes annoyingBlink {
    0%, 80% {
        opacity: 1;
    }
    90% {
        opacity: 0;
    }
    100% {
        opacity: 1;
    }
}

@keyframes robotAttack {
    0% {
        transform: translateX(0px) translateY(0px) rotateY(0deg) scale(1);
    }
    25% {
        transform: translateX(-12px) translateY(-4px) rotateY(20deg) scale(1.1);
    }
    50% {
        transform: translateX(-18px) translateY(0px) rotateY(0deg) scale(1.2);
    }
    75% {
        transform: translateX(-12px) translateY(-4px) rotateY(-20deg) scale(1.1);
    }
    100% {
        transform: translateX(0px) translateY(0px) rotateY(0deg) scale(1);
    }
}

@keyframes gunAim {
    0%, 40% {
        transform: rotate(0deg);
    }
    45%, 55% {
        transform: rotate(-15deg);
    }
    60%, 100% {
        transform: rotate(0deg);
    }
}

@keyframes laserShoot {
    0%, 40% {
        opacity: 0;
        transform: translateY(-50%) scaleX(0);
        box-shadow: 0 0 0px #ff4757, 0 0 0px #ff6b6b;
    }
    45%, 55% {
        opacity: 1;
        transform: translateY(-50%) scaleX(1);
        box-shadow: 0 0 12px #ff4757, 0 0 24px #ff6b6b, 0 0 36px #ffa502;
    }
    60%, 100% {
        opacity: 0;
        transform: translateY(-50%) scaleX(0);
        box-shadow: 0 0 0px #ff4757, 0 0 0px #ff6b6b;
    }
}

@keyframes muzzleFlash {
    0%, 40% {
        opacity: 0;
        transform: translateY(-50%) scale(0);
    }
    45%, 50% {
        opacity: 1;
        transform: translateY(-50%) scale(1.5);
    }
    55% {
        opacity: 0.7;
        transform: translateY(-50%) scale(1);
    }
    60%, 100% {
        opacity: 0;
        transform: translateY(-50%) scale(0);
    }
}

@keyframes explosionBlast {
    0%, 40% {
        width: 0px;
        height: 0px;
        opacity: 0;
    }
    45%, 50% {
        width: 15px;
        height: 15px;
        opacity: 1;
    }
    55% {
        width: 25px;
        height: 25px;
        opacity: 0.5;
    }
    60%, 100% {
        width: 35px;
        height: 35px;
        opacity: 0;
    }
}

@keyframes speechBubble {
    0%, 30% {
        opacity: 1;
        transform: translateY(-50%) scale(1);
    }
    35%, 65% {
        opacity: 1;
        transform: translateY(-50%) scale(1.2);
    }
    70%, 100% {
        opacity: 1;
        transform: translateY(-50%) scale(1);
    }
}

@keyframes textShake {
    0% {
        transform: translateX(0px);
    }
    25% {
        transform: translateX(-1px);
    }
    50% {
        transform: translateX(1px);
    }
    75% {
        transform: translateX(-1px);
    }
    100% {
        transform: translateX(0px);
    }
}

@keyframes leftAttackerArmSwing {
    0% { transform: rotate(-10deg); }
    50% { transform: rotate(10deg); }
    100% { transform: rotate(-10deg); }
}

@keyframes rightAttackerArmSwing {
    0% { transform: rotate(10deg); }
    50% { transform: rotate(-10deg); }
    100% { transform: rotate(10deg); }
}

@keyframes leftAttackerLegSwing {
    0% { transform: rotate(-5deg); }
    50% { transform: rotate(5deg); }
    100% { transform: rotate(-5deg); }
}

@keyframes rightAttackerLegSwing {
    0% { transform: rotate(5deg); }
    50% { transform: rotate(-5deg); }
    100% { transform: rotate(5deg); }
}

@keyframes attackerBlink {
    0%, 70% {
        opacity: 1;
    }
    75%, 85% {
        opacity: 0;
    }
    90%, 100% {
        opacity: 1;
    }
}

@keyframes thinkingPulse {
    0% {
        transform: scale(0.5);
        opacity: 0.3;
    }
    50% {
        transform: scale(1.2);
        opacity: 1;
    }
    100% {
        transform: scale(0.5);
        opacity: 0.3;
    }
}

@keyframes robotBlink {
    0%, 90% {
        opacity: 1;
    }
    95% {
        opacity: 0;
    }
    100% {
        opacity: 1;
    }
}


</style>
