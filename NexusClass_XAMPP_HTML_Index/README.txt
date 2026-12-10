NEXUS CLASS - HTML INDEX VERSION
================================

This version starts from:

index.html

The front page/login interface is HTML.
PHP is still used for the backend, database, authentication, classes,
assignments, submissions, materials, and grading.

HOW TO RUN WITH XAMPP
---------------------

1. Extract this folder into:

C:\xampp\htdocs\NexusClass_XAMPP_HTML_Index

2. Open XAMPP Control Panel.

3. Start:
- Apache
- MySQL

4. Open:

http://localhost/phpmyadmin

5. Import:

database.sql

6. Open the project:

http://localhost/NexusClass_XAMPP_HTML_Index/

Apache will load:

index.html

You can also open it explicitly:

http://localhost/NexusClass_XAMPP_HTML_Index/index.html

7. Select Create one on the login page to register as a student or teacher.

IMPORTANT
---------

Do NOT double-click index.html from Windows Explorer using file://

Use localhost through XAMPP because the login form connects to PHP and MySQL.

PASSWORD RESET
--------------

For an existing installation, import migrations/001_password_reset_tokens.sql
in phpMyAdmin. The migration can be run again and preserves existing accounts
and classroom data. database.sql is for a fresh setup and recreates the tables.

Choose Forgot password? on the login page and enter your registered email.
On localhost, open %TEMP%\nexusclass-reset-mail in File Explorer. Open the
message addressed to you in a text editor and follow its reset link. Links
expire after 30 minutes, and changing the password signs out older sessions.

For email delivery, configure PHP mail() in XAMPP and set these environment
variables for Apache:

NEXUSCLASS_BASE_URL     Your application's full HTTPS URL, including its folder
NEXUSCLASS_RESET_FROM   The sender address authorized by your mail service

MAIN FILES
----------

index.html             Main HTML login page
login.php              PHP login processor
register.php           Registration
forgot_password.php    Password reset request form
reset_password.php     Set a new password from a reset link
dashboard.php          Dashboard
class.php              Class page
assignment.php         Assignment page
create_class.php       Teacher creates class
join_class.php         Student joins class
create_assignment.php  Teacher creates assignment
grade_submission.php   Teacher grades work
upload_material.php    Teacher uploads materials
assets/style.css       CSS
config/app.json        JSON settings
database.sql           MySQL database

PRESENTATION LINE GUIDE
-----------------------
Ranges below point to the actual code in the commented files.
Read the comment above a range to introduce that part of the demo.

GRADE SUBMISSION
For a 50-point assignment, try entering 45 and some feedback.
Return Grade sends those values to the POST handler in the same file.
The student can then see the saved score and feedback on the assignment page.

grade_submission.php
          6  Require the teacher role before opening the grading page.
       9-23  Load the submission, student, assignment points, class owner, and any existing grade.
         26  Allow grading only for the teacher who owns this class.
      29-32  Read the score and feedback sent by the Return Grade form after checking its token.
      35-37  Reject any score below zero or above the assignment's maximum points.
      40-41  Update the score, feedback, and grading timestamp when a grade already exists.
      44-45  Insert the first grade for this submission.
      48-50  Mark the submission as graded, confirm the save, and return to the assignment.
      57-83  Show the student's submitted answer, file, or link for review before grading.
      86-98  Display the grading form with the maximum score and any saved grade and feedback.

SIGN-IN AND REGISTRATION

index.html
        4-9  Load the shared stylesheet and set up the browser tab and mobile viewport.
      13-17  Show the site name and link it to this home page.
      20-30  Build the welcome card for students and teachers.
      33-59  Send the email and password by POST to login.php for verification.
         61  Link to password reset.
      63-67  Send new users to the account registration page.

login.php
        3-9  Load the shared code and send signed-in users straight to the dashboard.
      12-19  Read and validate the email and password from the login form.
      22-31  Use a prepared query to find the account and password version by email.
      33-44  Check the password hash, start the signed-in session, or show an error.
      46-61  Render the fallback login page and submit new attempts to this route.
      63-97  Show the login fields and links to password reset, home, and registration.

register.php
        3-7  Load the shared code and redirect users who already signed in.
      10-18  Check the form token and validate the account fields and role.
      21-28  Save the new account with a hashed password or report a database error.
      33-41  Render the signup page and include the CSRF token in its POST form.
      43-61  Collect the name, email, password, and student or teacher role.

logout.php
        3-6  Start session access, clear the stored user, and destroy the session.
          9  Return the browser to the public sign-in page.

DASHBOARD AND CLASSROOMS

dashboard.php
        6-9  Require login and read the current user's ID and role.
      12-22  Load the teacher's classes with student and assignment counts.
      25-36  Find the latest submissions in the teacher's classes that still need a grade.
      39-49  Load classes the student joined and count assignments due today or later.
      52-70  Derive each student's dashboard status and include any recorded score.
      74-89  Show the user's name and a Create Class or Join Class link for their role.
     92-120  Render links to each class and show the role-specific class details.
    123-141  Link the teacher's ungraded submissions to grade_submission.php.
    144-166  Show students their assignment links, due dates, statuses, and scores.

create_class.php
          6  Limit class creation to the teacher role.
       9-17  Check the form token and require a class name.
      20-24  Generate a join code and retry if it is already in use.
      27-30  Save the class under the current teacher and open the new class page.
      37-56  Render the class creation form and send its fields to the POST handler.

join_class.php
          6  Limit enrollment through this page to students.
       9-18  Check the token, normalize the join code, and look up the class.
      21-28  Save the student-to-class membership and redirect to the class page.
      35-45  Show the class-code form that sends the enrollment request.

class.php
       6-13  Require login and load the class and teacher by the class ID in the URL.
      16-23  Allow access for the teacher who owns the class or a student enrolled in it.
      26-35  Verify and save a teacher's announcement, then return to the class page.
      38-40  Load announcements from newest to oldest for the stream.
      43-51  Load assignments in due-date order and count each one's submissions.
      54-64  Load class materials and the roster of enrolled students.
      69-80  Show class information and the code students use to join.
      85-94  Show the announcement form to the teacher.
     97-114  Render the saved announcements with their authors and dates.
    119-142  List the classwork and show the assignment creation link to the teacher.
    145-168  List materials and open the uploaded file if one is available, or the saved link.
    171-185  Show the teacher and enrolled students in the People panel.

ASSIGNMENTS AND LEARNING MATERIALS

create_assignment.php
        6-9  Require the teacher role and verify that they own the selected class.
      12-20  Validate the form token and read the title, points, instructions, and due date.
      23-34  Save an optional attachment, insert the assignment, and return to the class page.
      41-65  Render a multipart form for the assignment fields and optional file attachment.

upload_material.php
        6-9  Require the teacher role and verify ownership of the selected class.
      12-20  Check the token and read the title, optional description, and link.
      23-28  Save the uploaded file if supplied and require at least a file or a link.
      31-38  Insert the material with its file path and/or link and return to the class page.
      45-65  Render the multipart form for the teacher's resource.

assignment.php
       6-18  Require login and load the selected assignment with its class and teacher.
      21-24  Allow the class owner or enrolled student to open the assignment.
      27-31  Read the student's text and link after checking the form token.
      34-37  Save the uploaded submission file if the student attached one.
      40-44  Find earlier work by this student and set the status using the due date.
      47-60  Update the existing submission or insert a new one. Keep the old file unless replaced.
      63-68  Confirm the submission and reopen the assignment, or show an upload error.
      71-82  Load the signed-in student's submission and the grade tied to that row.
      85-94  Load all submissions and their grades for the teacher's view.
    100-121  Display the assignment title, deadline, instructions, points, and optional attachment.
    124-140  Show the student's current submission, grade, and feedback if available.
    143-157  Send new or revised work to this route. The file input requires multipart encoding.
    161-178  List student submissions and link each row to its grading page.

SHARED PHP, CONFIGURATION AND STYLING

partials.php
        3-6  Read the configured app name and current user for the page header.
       9-19  Render the document header, shared stylesheet, and app link.
      21-35  Show signed-in users their role-specific navigation and profile information.
      38-39  Open the main content area and render any pending flash message.
      44-51  Close the page layout and render the shared footer.

config/helpers.php
        3-5  Start a PHP session only when one is not already active.
       8-13  Read app.json for the name, upload rules, and timezone. The README lists its exact settings lines.
      16-18  Escape values before inserting them into HTML.
      21-24  Send a redirect header and stop processing the current request.
      27-60  Check the user's session and password version and enforce any required role.
      63-69  Read the signed-in user's ID and role from the session.
      72-87  Create a session token and verify it on form requests that call verify_csrf().
     90-100  Store a message in the session, display it once, and then clear it.
    103-105  Generate the eight-character join code used for a new class.
    108-111  Convert a stored assignment status into a styled label.
    114-131  Check whether a file was included and enforce the configured size and extension rules.
    133-144  Generate a safe filename, store the file in its uploads folder, and return its relative path.
    146-157  Check teacher ownership or student enrollment before serving protected class features.

config/database.php
        3-9  Set the local XAMPP database details and build the PDO connection string.
      11-15  Use exceptions, named result columns, and native prepared statements.
      18-26  Connect PHP to MySQL and show setup guidance if the connection fails.

config/app.json
     2-4    Set the app name, tagline, and upload size limit.
    5-13    List the allowed upload file extensions.
      14    Select the PHP application timezone.
            JSON has no comment syntax. See config/helpers.php for its reader.

assets/style.css
       2-14  Define shared colors, shadows, and corner radii used throughout the app.
      16-24  Set the basic box model, typography, page colors, and link appearance.
      26-49  Style the navigation header, main page width, and section headings.
      51-62  Arrange classroom cards and panels with grid and flexbox.
      64-82  Style lists, roster entries, avatars, and stream posts.
      84-96  Style the classroom header and make the join code visible.
     98-117  Style form spacing, fields, focus states, and buttons.
    119-128  Style messages and the sign-in and registration cards.
    130-137  Give each assignment and submission status a recognizable badge.
    139-151  Style the due date, grade, submitted answer, and other detail panels.
    154-161  Stack navigation and columns on smaller screens.

DATABASE SCHEMA

database.sql
        2-6  Create or select the NexusClass database with Unicode encoding.
       9-19  Reset the application tables before recreating the schema.
      22-29  Store account details, password hashes, and roles in users.
      32-39  Store reset token hashes, expiration times, and password versions.
      42-53  Connect each class to its teacher and give it a unique join code.
      56-66  Link students to classes and allow each student to join a class once.
      69-79  Store teacher announcements and relate them to classrooms.
      82-97  Store class assignments, deadlines, points, and optional attachments.
    100-113  Store materials with an optional uploaded file path or external URL.
    116-130  Allow one submission per student and assignment and record its status.
    133-144  Allow one grade per submission, with a score and feedback from the teacher.
