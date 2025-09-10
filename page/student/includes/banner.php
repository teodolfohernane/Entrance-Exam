<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<div class="page-banner">
    <div class="banner-pattern">
        <svg xmlns='http://www.w3.org/2000/svg' width='100%' height='100%' viewBox='0 0 200 200' preserveAspectRatio='xMidYMid slice'>
            <path fill='#2EB62C' d='M0 0h200v200H0z'/>
            <g fill='#FFFFFF' opacity='1'>
                <path opacity='.6' d='M14 89.5l69.75-61.25L100 127z'/>
                <path opacity='.5' d='M83.75 28.25L167 43l-67 84z'/>
                <path opacity='.3' d='M100 127l-6 53.5-80-91z'/>
                <path opacity='.4' d='M83.75 28.25L94-19.5 167 43z'/>
                <path opacity='.2' d='M167 43l46.5 46.5L100 127zM-33 43l46.5 46.5L-100 127z'/>
                <path opacity='.8' d='M94 180.5l73-35.833L100 127'/>
                <path opacity='.3' d='M167 144.667L213.5 89.5l24.834 70.833zM-33 144.667L13.5 89.5l24.834 70.833z'/>
                <path d='M167 145v98'/>
                <path opacity='.3' d='M167 144.667V243l-73-62.5zM167-55v98L94-19.5z'/>
                <path opacity='.6' d='M100 127l113.5-37.5-46.5 55.167zM-100 127L13.5 89.5-33 144.667z'/>
                <path opacity='.3' d='M38.334-39.667L83.75 28.25 94-19.5z'/>
                <path opacity='.6' d='M14 89.5l80 91-55.666-20.167z'/>
                <path opacity='.5' d='M167 144.667l71.334 15.666L167 243z'/>
                <path opacity='.6' d='M167-55l71.334 15.333L167 43z'/>
                <path opacity='.5' d='M-33 145l71.334 15.333L-33 243z'/>
                <path opacity='.6' d='M-33-55l71.334 15.333L-33 43z'/>
                <path opacity='.2' d='M38.334-39.667L83.75 28.25-33 43z'/>
                <path opacity='.3' d='M38.334 160.334L83.75 228.25 94 180.501z'/>
                <path opacity='.2' d='M38.334 160.334L83.75 228.25-33 243z'/>
                <path opacity='.4' d='M83.75 228.25L94 180.5l73 62.5z'/>
                <path opacity='.2' d='M238.334-39.667L283.75 28.25 167 43z'/>
            </g>
        </svg>
    </div>
    <div class="banner-content">
        <div class="banner-text">
            <h1>Welcome, <strong><?php 
                if (isset($_SESSION['username'])) {
                    echo $_SESSION['username'];
                } elseif (isset($_SESSION['name'])) {
                    echo $_SESSION['name'];
                } elseif (isset($_SESSION['full_name'])) {
                    echo $_SESSION['full_name'];
                } elseif (isset($_SESSION['first_name'])) {
                    echo $_SESSION['first_name'];
                } else {
                    echo 'Student';
                }
            ?></strong></h1>
            <p>Manage your dashboard</p>
        </div>
    </div>
</div>
