<?php
session_start();

require_once __DIR__ . '/config/database.php';

$contactMessage = '';
$contactSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'contact') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $messageText = trim($_POST['message'] ?? '');

    if ($name === '' || $email === '' || $subject === '' || $messageText === '') {
        $contactMessage = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $contactMessage = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO inquiries (name, email, subject, message)
                 VALUES (:name, :email, :subject, :message)'
            );
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':subject' => $subject,
                ':message' => $messageText
            ]);

            $contactSuccess = true;
            $contactMessage = 'Message sent — thank you!';
        } catch (PDOException $e) {
            $contactMessage = 'Unable to send your message right now. Please try again.';
        }
    }
}

$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RoomWatch — Room Availability &amp; Scheduling</title>


<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
  :root{
    --maroon: #6E1E2E;
    --maroon-dark: #4E1521;
    --gold: #C7A24B;
    --cream: #FBF7F0;
    --ink: #2A2222;
    --vacant: #2E7D4F;
    --occupied: #B23A3A;
    --reserved: #C7862A;
  }
  body{
    font-family: 'Inter', sans-serif;
    color: var(--ink);
    background: var(--cream);
    scroll-behavior: smooth;
  }
  h1,h2,h3,.brand{
    font-family: 'Fraunces', serif;
  }
  .navbar{
    background: var(--maroon) !important;
  }
  .navbar-brand{
    font-family: 'Fraunces', serif;
    font-weight: 700;
    letter-spacing: .3px;
  }
  .navbar .nav-link{
    color: rgba(255,255,255,.85) !important;
    font-weight: 500;
  }
  .navbar .nav-link:hover, .navbar .nav-link.active{
    color: var(--gold) !important;
  }
  .btn-gold{
    background: var(--gold);
    border-color: var(--gold);
    color: var(--maroon-dark);
    font-weight: 600;
  }
  .btn-gold:hover{
    background: #b6913c;
    border-color: #b6913c;
    color: #fff;
  }
  .btn-maroon{
    background: var(--maroon);
    border-color: var(--maroon);
    color: #fff;
    font-weight: 600;
  }
  .btn-maroon:hover{
    background: var(--maroon-dark);
    border-color: var(--maroon-dark);
    color: #fff;
  }
  section{
    scroll-margin-top: 76px;
  }
  #home{
    background: linear-gradient(135deg, var(--maroon) 0%, var(--maroon-dark) 65%);
    color: #fff;
    padding: 6rem 0 5rem;
  }
  #home .eyebrow{
    color: var(--gold);
    font-weight: 600;
    letter-spacing: .5px;
  }
  #home h1{
    font-size: 2.9rem;
    line-height: 1.15;
  }
  .stat-box{
    border-left: 3px solid var(--gold);
    padding-left: .9rem;
  }
  .stat-box .num{
    font-family: 'Fraunces', serif;
    font-size: 1.9rem;
    font-weight: 700;
  }
  .section-pad{
    padding: 4.5rem 0;
  }
  .section-tag{
    color: var(--maroon);
    font-weight: 600;
    font-size: .85rem;
  }
  .room-card{
    background: #fff;
    border: 1px solid #e9e0d3;
    border-radius: .55rem;
    padding: 1.1rem 1.2rem;
    height: 100%;
    transition: box-shadow .15s ease, transform .15s ease;
  }
  .room-card:hover{
    box-shadow: 0 8px 22px rgba(110,30,46,.1);
    transform: translateY(-2px);
  }
  .room-card .room-name{
    font-family: 'Fraunces', serif;
    font-weight: 600;
    font-size: 1.15rem;
  }
  .status-pill{
    font-size: .75rem;
    font-weight: 600;
    padding: .28rem .65rem;
    border-radius: 30px;
    display: inline-flex;
    align-items: center;
    gap: .35rem;
  }
  .status-pill .dot{
    width: 8px; height: 8px; border-radius: 50%;
  }
  .status-vacant{ background: rgba(46,125,79,.1); color: var(--vacant); }
  .status-vacant .dot{ background: var(--vacant); }
  .status-occupied{ background: rgba(178,58,58,.1); color: var(--occupied); }
  .status-occupied .dot{ background: var(--occupied); }
  .status-reserved{ background: rgba(199,134,42,.1); color: var(--reserved); }
  .status-reserved .dot{ background: var(--reserved); }

  .live-badge{
    font-size: .72rem;
    color: #6d6d6d;
  }
  .live-dot{
    width: 7px; height: 7px; border-radius: 50%;
    background: var(--vacant);
    display: inline-block;
    animation: pulse 1.6s infinite;
    margin-right: 5px;
  }
  @keyframes pulse{
    0%{ box-shadow: 0 0 0 0 rgba(46,125,79,.5);}
    70%{ box-shadow: 0 0 0 6px rgba(46,125,79,0);}
    100%{ box-shadow: 0 0 0 0 rgba(46,125,79,0);}
  }
  .filter-bar{
    background:#fff;
    border: 1px solid #e9e0d3;
    border-radius: .55rem;
    padding: 1rem;
  }
  .booking-panel{
    background:#fff;
    border: 1px solid #e9e0d3;
    border-radius: .6rem;
    padding: 1.6rem;
  }
  .schedule-row td, .schedule-row th{
    vertical-align: middle;
    font-size: .9rem;
  }
  #about{ background: #f2ebdd; }
  .value-num{
    font-family: 'Fraunces', serif;
    color: var(--maroon);
    font-weight: 700;
    font-size: 1.6rem;
  }
  footer{
    background: var(--maroon-dark);
    color: rgba(255,255,255,.75);
  }
  footer a{ color: var(--gold); text-decoration: none; }
  .form-label{ font-weight: 600; font-size: .88rem; }
  ::selection{ background: var(--gold); color: #fff; }
</style>
</head>
<body>


<nav class="navbar navbar-expand-lg navbar-dark fixed-top shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="#home"><i class="bi bi-door-open-fill me-1"></i>RoomWatch</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link scroll-link" href="#home">Home</a></li>
        <li class="nav-item"><a class="nav-link scroll-link" href="#services">Room Scheduler</a></li>
        <li class="nav-item"><a class="nav-link scroll-link" href="#about">About</a></li>
        <li class="nav-item"><a class="nav-link scroll-link" href="#contact">Contact</a></li>
        <?php if (isset($_SESSION['user_id'])): ?>
          <li class="nav-item d-flex align-items-center ms-lg-2">
            <span class="navbar-text text-white me-2">
              Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
          </li>
        <?php else: ?>
          <li class="nav-item ms-lg-2"><a class="nav-link" href="login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-gold btn-sm mt-1 mt-lg-0" href="register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>


<section id="home">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-7">
        <div class="eyebrow mb-2">Room Availability &amp; Scheduling</div>
        <h1 class="mb-3">Know which room is free. Book it for your class in seconds.</h1>
        <p class="fs-5" style="color:rgba(255,255,255,.85);">
          RoomWatch shows real-time room status — vacant, occupied, or reserved — and lets
          faculty and students schedule a room directly against that live availability,
          so nobody double-books a classroom or walks around campus checking doors again.
        </p>
        <div class="d-flex gap-2 mt-4">
          <a href="#services" class="btn btn-gold btn-lg scroll-link">Check Room Availability</a>
          <a href="#about" class="btn btn-outline-light btn-lg scroll-link">How it Works</a>
        </div>
        <div class="row mt-5 g-4">
          <div class="col-4">
            <div class="stat-box">
              <div class="num" id="statTotal">--</div>
              <div class="small" style="color:rgba(255,255,255,.7);">Rooms tracked</div>
            </div>
          </div>
          <div class="col-4">
            <div class="stat-box">
              <div class="num" id="statVacant">--</div>
              <div class="small" style="color:rgba(255,255,255,.7);">Vacant right now</div>
            </div>
          </div>
          <div class="col-4">
            <div class="stat-box">
              <div class="num" id="statToday">--</div>
              <div class="small" style="color:rgba(255,255,255,.7);">Bookings today</div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block text-center">
        <i class="bi bi-calendar2-week" style="font-size:12rem; color:rgba(255,255,255,.12);"></i>
      </div>
    </div>
  </div>
</section>


<section id="services" class="section-pad">
  <div class="container">
    <div class="section-tag mb-1">PRODUCTS / SERVICES</div>
    <h2 class="mb-2">Live Room Scheduler</h2>
    <p class="text-muted mb-4" style="max-width:640px;">
      Statuses update automatically — including bookings made by other users — so the board
      you're looking at reflects what's actually happening on campus right now.
    </p>

    <div class="d-flex align-items-center gap-2 mb-4 live-badge">
      <span class="live-dot"></span> Live — refreshing automatically
      <span class="ms-2" id="lastUpdated"></span>
    </div>

   
    <div class="filter-bar mb-4">
      <div class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label mb-1">Building</label>
          <select class="form-select" id="filterBuilding">
            <option value="">All buildings</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label mb-1">Room type</label>
          <select class="form-select" id="filterType">
            <option value="">All types</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Min. capacity</label>
          <input type="number" min="0" class="form-control" id="filterCapacity" placeholder="Any">
        </div>
        <div class="col-md-2">
          <label class="form-label mb-1">Status</label>
          <select class="form-select" id="filterStatus">
            <option value="">All statuses</option>
            <option value="vacant">Vacant</option>
            <option value="occupied">Occupied</option>
            <option value="reserved">Reserved soon</option>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-maroon w-100" id="btnResetFilters">Reset</button>
        </div>
      </div>
    </div>

    
    <div class="row g-3" id="roomGrid">
      <div class="col-12 text-center text-muted py-5" id="roomGridLoading">Loading rooms…</div>
    </div>

    <hr class="my-5">

    <div class="row g-4">
     
      <div class="col-lg-5">
        <div class="booking-panel">
          <h4 class="mb-1">Reserve a Room</h4>
          <p class="text-muted small mb-3">Bookings are checked against existing reservations automatically, so a double-booked slot will be rejected.</p>
          <?php if (!$isLoggedIn): ?>
            <div class="alert alert-warning py-2 small mb-3">
              Please <a href="login.php" class="alert-link">log in</a> before reserving a room.
            </div>
          <?php endif; ?>
          <form id="bookingForm" data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>">
            <div class="mb-3">
              <label class="form-label">Room</label>
              <select class="form-select" id="bkRoom" required></select>
            </div>
            <div class="row g-2">
              <div class="col-6 mb-3">
                <label class="form-label">Date</label>
                <input type="date" class="form-control" id="bkDate" required>
              </div>
              <div class="col-3 mb-3">
                <label class="form-label">Start</label>
                <input type="time" class="form-control" id="bkStart" required>
              </div>
              <div class="col-3 mb-3">
                <label class="form-label">End</label>
                <input type="time" class="form-control" id="bkEnd" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Class / Purpose</label>
              <input type="text" class="form-control" id="bkSubject" placeholder="e.g. IT 302 — Systems Integration" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Booked by</label>
              <input type="text" class="form-control" id="bkName"
                     value="<?= $isLoggedIn ? htmlspecialchars($_SESSION['user_name']) : '' ?>"
                     placeholder="Your name" required <?= $isLoggedIn ? 'readonly' : '' ?>>
            </div>
            <div id="bookingAlert" class="alert d-none py-2 small mb-3"></div>
            <button type="submit" class="btn btn-gold w-100" <?= $isLoggedIn ? '' : 'disabled' ?>>Reserve Room</button>
          </form>
        </div>
      </div>

    
      <div class="col-lg-7">
        <div class="booking-panel h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">Schedule</h4>
            <input type="date" class="form-control form-control-sm" style="width:auto;" id="scheduleDate">
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle schedule-row">
              <thead>
                <tr class="text-muted small text-uppercase">
                  <th>Room</th><th>Time</th><th>Class / Purpose</th><th>Booked by</th><th></th>
                </tr>
              </thead>
              <tbody id="scheduleBody">
                <tr><td colspan="5" class="text-center text-muted py-4">No bookings for this date yet.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>


<section id="about" class="section-pad">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <div class="section-tag mb-1">ABOUT</div>
        <h2 class="mb-3">Why RoomWatch exists</h2>
        <p>
          With a limited number of classrooms and laboratories and many classes running the same
          day, it's often hard to know which rooms are actually free. The usual fix — walking
          room to room, or routing a request through the registrar and waiting — wastes time and
          still leads to the occasional double-booking.
        </p>
        <p>
          RoomWatch keeps availability live and lets anyone reserve an open room directly against
          it, so faculty, staff, and students can find and book a usable room without leaving
          their desk.
        </p>
        <div class="row g-4 mt-2">
          <div class="col-6">
            <div class="value-num">Real-time</div>
            <div class="small text-muted">Vacant, occupied, or reserved — updated live.</div>
          </div>
          <div class="col-6">
            <div class="value-num">Conflict-free</div>
            <div class="small text-muted">New requests are checked against existing bookings.</div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="booking-panel">
          <h5 class="mb-3">How a booking works</h5>
          <ol class="ps-3">
            <li class="mb-2">Filter the room board by building, type, or capacity.</li>
            <li class="mb-2">Pick a room showing as <strong>Vacant</strong> for your date and time.</li>
            <li class="mb-2">Fill in the reservation form with your class and time slot.</li>
            <li class="mb-2">The system checks that slot against every existing booking for that room.</li>
            <li>If it's clear, the reservation is confirmed and the board updates for everyone.</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
</section>


<section id="contact" class="section-pad" style="background:var(--maroon); color:#fff;">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-5">
        <div class="section-tag mb-1" style="color:var(--gold);">CONTACT</div>
        <h2 class="mb-3">Get in touch</h2>
        <p style="color:rgba(255,255,255,.85);">
          Questions about a reservation, a room that should be added, or a scheduling conflict?
          Send a message and it'll be routed to the room administrator.
        </p>
        <div class="mt-4">
          <div class="mb-2"><i class="bi bi-envelope-fill me-2" style="color:var(--gold);"></i>rooms@campus.edu.ph</div>
          <div class="mb-2"><i class="bi bi-telephone-fill me-2" style="color:var(--gold);"></i>(049) 511-1000</div>
          <div><i class="bi bi-geo-alt-fill me-2" style="color:var(--gold);"></i>Registrar's Office, Main Building</div>
        </div>
      </div>
      <div class="col-lg-7">
        <form id="contactForm" class="row g-3" method="POST" action="index.php">
          <input type="hidden" name="form_type" value="contact">
          <div class="col-md-6">
            <label class="form-label" style="color:#fff;">Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" style="color:#fff;">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label" style="color:#fff;">Subject</label>
            <input type="text" name="subject" class="form-control" required>
          </div>
          <div class="col-12">
            <label class="form-label" style="color:#fff;">Message</label>
            <textarea name="message" class="form-control" rows="4" required></textarea>
          </div>
          <div class="col-12">
            <button class="btn btn-gold" type="submit">Send Message</button>
            <?php if ($contactMessage !== ''): ?>
              <span class="ms-2 small" style="color:<?= $contactSuccess ? 'var(--gold)' : '#ffb3b3' ?>;">
                <?= htmlspecialchars($contactMessage) ?>
              </span>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<footer class="py-4">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center small">
    <div>© 2026 RoomWatch — Room Availability &amp; Scheduling System.</div>
    <div><a href="#home" class="scroll-link">Back to top ↑</a></div>
  </div>
</footer>


<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>

<script>
$(function(){

  
  $('.scroll-link').on('click', function(e){
    e.preventDefault();
    var target = $($(this).attr('href'));
    if(target.length){
      $('html, body').animate({ scrollTop: target.offset().top - 65 }, 500);
    }
    $('.navbar-collapse').collapse('hide');
  });

  $(window).on('scroll', function(){
    var pos = $(window).scrollTop() + 90;
    $('section').each(function(){
      var top = $(this).offset().top;
      var bottom = top + $(this).outerHeight();
      var id = $(this).attr('id');
      if(pos >= top && pos < bottom){
        $('.nav-link').removeClass('active');
        $('.nav-link[href="#' + id + '"]').addClass('active');
      }
    });
  });

 
  var ROOMS = [];
  var BOOKINGS = [];
  var pollTimer = null;

  function pad(n){ return n < 10 ? '0'+n : ''+n; }
  function todayStr(){
    var d = new Date();
    return d.getFullYear() + '-' + pad(d.getMonth()+1) + '-' + pad(d.getDate());
  }
  function nowMinutes(){
    var d = new Date();
    return d.getHours()*60 + d.getMinutes();
  }
  function toMinutes(t){
    var parts = t.split(':');
    return parseInt(parts[0],10)*60 + parseInt(parts[1],10);
  }

  
  function loadBookings(){
    return $.getJSON('api/bookings.php')
      .then(function(data){
        BOOKINGS = Array.isArray(data) ? data : [];
      })
      .catch(function(){
        BOOKINGS = [];
      });
  }

 
  function loadRooms(){
    return $.getJSON('api/rooms.php')
      .then(function(data){
        ROOMS = Array.isArray(data) ? data : [];
      })
      .catch(function(){
        ROOMS = [];
      });
  }

  function initRoomOptions(){
    var buildings = [...new Set(ROOMS.map(r => r.building))];
    var types = [...new Set(ROOMS.map(r => r.type))];

    $('#filterBuilding option:not(:first)').remove();
    $('#filterType option:not(:first)').remove();
    $('#bkRoom').empty();

    buildings.forEach(b => $('#filterBuilding').append($('<option>').val(b).text(b)));
    types.forEach(t => $('#filterType').append($('<option>').val(t).text(t)));

    ROOMS.forEach(r => {
      $('#bkRoom').append(
        $('<option>').val(r.id).text(r.name + ' — ' + r.building)
      );
    });

    $('#bkDate').val(todayStr());
    $('#scheduleDate').val(todayStr());
  }

  
  function roomStatus(roomId, dateStr){
    var relevant = BOOKINGS.filter(b => b.roomId === roomId && b.date === dateStr);
    if(dateStr !== todayStr()){
      return relevant.length ? 'reserved' : 'vacant';
    }
    var now = nowMinutes();
    var occupied = relevant.some(b => now >= toMinutes(b.start) && now < toMinutes(b.end));
    if(occupied) return 'occupied';
    var upcomingSoon = relevant.some(b => toMinutes(b.start) > now && toMinutes(b.start) <= now + 120);
    if(upcomingSoon) return 'reserved';
    return 'vacant';
  }

  function statusMeta(status){
    if(status === 'occupied') return { label:'Occupied now', cls:'status-occupied' };
    if(status === 'reserved') return { label:'Reserved soon', cls:'status-reserved' };
    return { label:'Vacant', cls:'status-vacant' };
  }

 
  function renderRoomGrid(){
    var fb = $('#filterBuilding').val();
    var ft = $('#filterType').val();
    var fc = parseInt($('#filterCapacity').val(), 10) || 0;
    var fs = $('#filterStatus').val();
    var dateStr = todayStr();

    var filtered = ROOMS.filter(function(r){
      if(fb && r.building !== fb) return false;
      if(ft && r.type !== ft) return false;
      if(fc && r.capacity < fc) return false;
      if(fs && roomStatus(r.id, dateStr) !== fs) return false;
      return true;
    });

    var $grid = $('#roomGrid');
    $grid.empty();

    if(!filtered.length){
      $grid.append('<div class="col-12 text-center text-muted py-5">No rooms match those filters.</div>');
    }

    filtered.forEach(function(r){
      var status = roomStatus(r.id, dateStr);
      var meta = statusMeta(status);
      var todaysCount = BOOKINGS.filter(b => b.roomId === r.id && b.date === dateStr).length;
      var card = $(
        '<div class="col-md-6 col-xl-4">' +
          '<div class="room-card">' +
            '<div class="d-flex justify-content-between align-items-start mb-2">' +
              '<div class="room-name">' + r.name + '</div>' +
              '<span class="status-pill ' + meta.cls + '"><span class="dot"></span>' + meta.label + '</span>' +
            '</div>' +
            '<div class="text-muted small mb-1"><i class="bi bi-building me-1"></i>' + r.building + '</div>' +
            '<div class="text-muted small mb-1"><i class="bi bi-tag me-1"></i>' + r.type + '</div>' +
            '<div class="text-muted small mb-3"><i class="bi bi-people me-1"></i>Capacity ' + r.capacity + '</div>' +
            '<div class="small text-muted">' + todaysCount + ' booking(s) today</div>' +
          '</div>' +
        '</div>'
      );
      $grid.append(card);
    });

    $('#roomGridLoading').remove();
  }

  
  function renderSchedule(){
    var dateStr = $('#scheduleDate').val() || todayStr();
    var rows = BOOKINGS.filter(b => b.date === dateStr).sort(function(a,b){
      return toMinutes(a.start) - toMinutes(b.start);
    });
    var $body = $('#scheduleBody');
    $body.empty();

    if(!rows.length){
      $body.append('<tr><td colspan="5" class="text-center text-muted py-4">No bookings for this date yet.</td></tr>');
      return;
    }

    rows.forEach(function(b){
      var room = ROOMS.find(r => r.id === b.roomId);
      $body.append(
        '<tr>' +
          '<td>' + (room ? room.name : b.roomId) + '</td>' +
          '<td>' + b.start + ' – ' + b.end + '</td>' +
          '<td>' + $('<div>').text(b.subject).html() + '</td>' +
          '<td>' + $('<div>').text(b.bookedBy).html() + '</td>' +
          '<td></td>' +
        '</tr>'
      );
    });
  }

  
  function renderStats(){
    var dateStr = todayStr();
    var vacantCount = ROOMS.filter(r => roomStatus(r.id, dateStr) === 'vacant').length;
    var todaysBookings = BOOKINGS.filter(b => b.date === dateStr).length;
    $('#statTotal').text(ROOMS.length);
    $('#statVacant').text(vacantCount);
    $('#statToday').text(todaysBookings);
  }

  function renderAll(){
    renderRoomGrid();
    renderSchedule();
    renderStats();
    $('#lastUpdated').text('· updated ' + new Date().toLocaleTimeString());
  }

  function refreshBookings(){
    loadBookings().then(renderAll);
  }

 
  $('#filterBuilding, #filterType, #filterCapacity, #filterStatus').on('change input', renderRoomGrid);
  $('#btnResetFilters').on('click', function(){
    $('#filterBuilding, #filterType, #filterStatus').val('');
    $('#filterCapacity').val('');
    renderRoomGrid();
  });
  $('#scheduleDate').on('change', renderSchedule);

 
  function showAlert(msg, type){
    $('#bookingAlert')
      .removeClass('d-none alert-danger alert-success')
      .addClass('alert-' + type)
      .text(msg);
  }

  $('#bookingForm').on('submit', function(e){
    if($(this).attr('data-logged-in') !== '1'){
      e.preventDefault();
      window.location.href = 'login.php';
      return;
    }

    e.preventDefault();

    var form = this;
    var roomId = $('#bkRoom').val();
    var date = $('#bkDate').val();
    var start = $('#bkStart').val();
    var end = $('#bkEnd').val();
    var subject = $('#bkSubject').val().trim();
    var bookedBy = $('#bkName').val().trim();

    if(!roomId || !date || !start || !end || !subject || !bookedBy){
      showAlert('Please fill in every field.', 'danger');
      return;
    }

    if(toMinutes(end) <= toMinutes(start)){
      showAlert('End time must be after the start time.', 'danger');
      return;
    }

    var formData = new FormData();
    formData.append('room_id', roomId);
    formData.append('date', date);
    formData.append('start', start);
    formData.append('end', end);
    formData.append('subject', subject);
    formData.append('booked_by', bookedBy);

    $.ajax({
      url: 'actions/booking_action.php',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json'
    })
    .done(function(response){
      if(response.success){
        showAlert(response.message, 'success');
        form.reset();
        $('#bkDate').val(todayStr());
        <?php if ($isLoggedIn): ?>
        $('#bkName').val(<?= json_encode($_SESSION['user_name']) ?>);
        <?php endif; ?>

        loadBookings().then(function(){
          renderAll();
        });
      } else {
        showAlert(response.message || 'Could not save the reservation.', 'danger');
      }
    })
    .fail(function(){
      showAlert('Could not connect to the booking system. Please try again.', 'danger');
    });
  });

  
 
  loadRooms().then(function(){
    initRoomOptions();
    refreshBookings();
  });

  pollTimer = setInterval(refreshBookings, 5000); // live updates across users

});
</script>
</body>
</html>