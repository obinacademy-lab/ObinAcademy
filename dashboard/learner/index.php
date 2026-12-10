<?php
// The learner's home is "My Courses".
require __DIR__ . '/../../includes/bootstrap.php';
require_login();
redirect('/dashboard/learner/courses.php');
