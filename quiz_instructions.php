<?php
include "config.php";
include "layout.php";

if (!isset($_SESSION['quiz_id'])) {
    echo "<script>history.back();</script>";
    die();
}
?>

<script type="text/javascript">
    const quiz = document.querySelector('#quiz');
    quiz.classList.add('current');
</script>

<!DOCTYPE html>
<html>

<head>
    <title>Quiz Instructions</title>
</head>

<body>
    <div class="container-fluid">
        <div class="exam-check-div">
            <div class="box-container">
                <?php
                $sql = "SELECT * FROM `quizzes` WHERE `quiz_id` = '{$_SESSION['quiz_id']}'";
                $result = mysqli_query($conn, $sql);
                $row = mysqli_fetch_array($result);

                $sql2 = "SELECT * FROM `students` WHERE `student_id` = '{$_SESSION['student_id']}'";
                $result2 = mysqli_query($conn, $sql2);
                $row2 = mysqli_fetch_array($result2);
                ?>
                <div class="card-header"><?php echo $row['title'] ?> Instructions</div>
                <div class="start_exam_containts">
                    <h3>Please Read the Instructions Carefully</h3>
                    <p class="exam_details">1) Total Questions - <?php echo $row['total_questions'] ?></p>
                    <p class="exam_details">2) Subject - <?php echo $row['subject'] ?></p>
                    <p class="exam_details">3) Total Time Duration is <?php echo $row['duration'] ?> Minutes</p>
                    <p class="exam_details_warn1">4) Once Started, you can't leave until the timer runs out, else your Quiz will be cancelled</p>
                    <p class="exam_details_warn2">5) Do Not Press Back or Refresh button, or Quiz will be cancelled</p>
                    <div class="text-center">
                        <div class="form-check pb-3">
                            <input class="form-check-input cursor-pointer" type="checkbox" id="quiz_agree_check" onclick="enable()">
                            <label class="form-check-label cursor-pointer" for="quiz_agree_check">
                                Agree and Start the quiz
                            </label>
                        </div>
                        <button type="button" class="btn btn-success" onclick="history.back()">Go Back</button>
                        <button type="button" class="btn btn-primary" id="start_quiz_check_btn" disabled>Agree and Continue</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script type="text/javascript">
        function enable() {
            if (document.getElementById("quiz_agree_check").checked)
                document.getElementById("start_quiz_check_btn").removeAttribute("disabled");
            else
                document.getElementById("start_quiz_check_btn").disabled = true;
        }

        $('#start_quiz_check_btn').click(function(e) {
            e.preventDefault();
            $.ajax({
                type: "POST",
                url: "api/student_quiz.php",
                data: {
                    'quiz_started': true,
                    'student_id': "<?php echo $_SESSION['student_id'] ?>",
                    'quiz_id': "<?php echo $row['quiz_id'] ?>",
                },
                success: function(response) {}
            });
            window.open('take_quiz.php', '_self')
        });
    </script>

</body>

</html>