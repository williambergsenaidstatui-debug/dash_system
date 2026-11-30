<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap');
:root{
  --bg:#f4f6f8;
  --bg-soft:#fff1f2;
  --panel:#ffffff;
  --panel-soft:#fafafa;
  --line:#e2e5ea;
  --text:#171717;
  --text-dim:#6b7280;
  --amber:#c9151b;
  --futebol:#c9151b;
  --basquete:#c9151b;
  --volei:#c9151b;
  --white:#ffffff;
  --black:#111111;
  --red:#c9151b;
  --red-dark:#9f1116;
  --red-soft:#fff1f2;
  --shadow-sm:0 8px 22px rgba(17,17,17,0.06);
  --shadow-md:0 18px 42px rgba(17,17,17,0.10);
  --shadow-lg:0 28px 70px rgba(17,17,17,0.13);
  --sidebar-width:230px;
  --sidebar-closed:72px;
  --font-display:'Poppins', sans-serif;
  --font-body:'Poppins', sans-serif;
  --font-mono:'JetBrains Mono', monospace;
}
*{box-sizing:border-box;}
html, body{margin:0; padding:0;}
body{
  min-height:100vh;
  font-family:var(--font-body);
  background:
    radial-gradient(circle at top left, rgba(201,21,27,0.10), transparent 330px),
    linear-gradient(180deg, rgba(201,21,27,0.04), rgba(201,21,27,0) 300px),
    var(--bg);
  color:var(--text);
}
::selection{background:var(--amber); color:var(--white);}
button{font-family:inherit; cursor:pointer;}
a{color:inherit; text-decoration:none;}
a:hover{color:var(--red);}
.bg-app{background:var(--bg);}
.app-navbar{
  background:rgba(255,255,255,.94);
  backdrop-filter:saturate(160%) blur(12px);
  border-bottom:1px solid var(--line);
  box-shadow:0 1px 18px rgba(17,17,17,.05);
}
.app-navbar .navbar-brand{font-weight:700; color:var(--black);}
.app-navbar .navbar-brand span{font-size:1rem;}
.app-card,
.app-card-soft{
  background:var(--panel);
  border:1px solid var(--line);
  border-radius:18px;
  box-shadow:var(--shadow-sm);
  transition:transform .18s ease, box-shadow .18s ease, border-color .18s ease;
}
.app-card-soft{background:var(--panel-soft);}
.app-card:hover,
.app-card-soft:hover,
.value-card:hover{
  box-shadow:var(--shadow-md);
  transform:translateY(-2px);
}
.card-body{padding:1.5rem;}
.hero-card{
  background:
    linear-gradient(145deg, rgba(255,255,255,.96), rgba(255,255,255,.86)),
    var(--panel);
  border:1px solid rgba(201,21,27,.12);
  border-radius:22px;
  box-shadow:var(--shadow-md);
}
.hero-card img{
  display:block;
  margin:0 auto 1.25rem;
  max-width:220px;
  width:auto;
  height:auto;
  object-fit:contain;
}
.value-card{
  height:100%;
  border:1px solid var(--line);
  border-radius:18px;
  box-shadow:var(--shadow-sm);
  transition:transform .18s ease, box-shadow .18s ease, border-color .18s ease;
}
.value-card:hover{border-color:rgba(201,21,27,.26);}
.app-kicker{
  display:inline-flex;
  align-items:center;
  gap:.45rem;
  width:max-content;
  max-width:100%;
  padding:.45rem .75rem;
  border-radius:999px;
  background:var(--red-soft);
  color:var(--red-dark);
  font-size:.72rem;
  font-weight:700;
  letter-spacing:.08em;
  text-transform:uppercase;
}
.app-btn-primary{
  background:var(--red);
  border-color:var(--red);
  color:var(--white) !important;
  box-shadow:0 10px 24px rgba(201,21,27,.20);
}
.app-btn-primary:hover,
.app-btn-primary:focus{
  background:var(--red-dark);
  border-color:var(--red-dark);
  color:var(--white) !important;
  box-shadow:0 12px 28px rgba(201,21,27,.26);
  transform:translateY(-1px);
}
.btn{
  border-radius:999px;
  font-weight:600;
}
.btn-sm{padding:.38rem .8rem;}
.btn-lg{padding:.8rem 1.15rem;}
.btn-outline-danger{
  --bs-btn-color:var(--red);
  --bs-btn-border-color:rgba(201,21,27,.35);
  --bs-btn-hover-bg:var(--red);
  --bs-btn-hover-border-color:var(--red);
}
.btn-outline-secondary{
  --bs-btn-color:#333;
  --bs-btn-border-color:rgba(15,23,42,.16);
  --bs-btn-hover-bg:#171717;
  --bs-btn-hover-border-color:#171717;
  --bs-btn-hover-color:#fff;
}
.app-brand-logo img,
.navbar-brand img{
  max-width:140px;
  width:auto;
  height:auto;
  object-fit:contain;
}
.section-title,
.page-title{
  color:var(--black);
  letter-spacing:0;
}
.section-title{font-weight:800;}
.text-muted{color:var(--text-dim) !important;}
.app-footer{
  color:var(--text-dim);
  border-color:var(--line) !important;
}
.form-control,
.form-select{
  min-height:46px;
  border-color:var(--line);
  border-radius:14px;
  background-color:#fff;
}
.form-control:focus,
.form-select:focus{
  border-color:rgba(201,21,27,.5);
  box-shadow:0 0 0 .22rem rgba(201,21,27,.12);
}
.form-label{
  color:#374151;
  font-weight:600;
}
.auth-shell{
  min-height:100vh;
  display:flex;
  align-items:center;
}
.auth-page{
  min-height:100vh;
  display:grid;
  grid-template-columns:minmax(0, 1.35fr) minmax(420px, .85fr);
  background:
    radial-gradient(circle at 12% 10%, rgba(201,21,27,.14), transparent 280px),
    linear-gradient(135deg, #ffffff 0%, #f4f6f8 48%, #fff1f2 100%);
}
.auth-visual{
  position:relative;
  min-height:100vh;
  padding:48px;
  display:flex;
  align-items:center;
  overflow:hidden;
}
.auth-visual::after{
  content:"";
  position:absolute;
  inset:auto 8% 8% auto;
  width:260px;
  height:260px;
  border:1px solid rgba(201,21,27,.15);
  border-radius:50%;
}
.auth-visual-inner{
  position:relative;
  z-index:1;
  width:min(760px, 100%);
}
.auth-brand-mark{
  display:flex;
  align-items:center;
  gap:1rem;
  margin-bottom:2rem;
}
.auth-brand-mark img{
  width:76px;
  height:76px;
  object-fit:contain;
  border-radius:20px;
  background:#fff;
  border:1px solid var(--line);
  box-shadow:var(--shadow-md);
  padding:.55rem;
}
.auth-brand-mark h1{
  margin:0;
  font-size:2rem;
  font-weight:800;
}
.auth-visual-title{
  max-width:680px;
  font-size:clamp(2.3rem, 4vw, 4.8rem);
  line-height:1;
  font-weight:800;
  margin:0 0 1rem;
}
.auth-visual-copy{
  max-width:620px;
  font-size:1.08rem;
  color:var(--text-dim);
  margin-bottom:2rem;
}
.auth-illustration{
  position:relative;
  width:min(640px, 100%);
  aspect-ratio:16 / 9;
  margin:1.5rem 0 2rem;
  border-radius:24px;
  background:
    linear-gradient(90deg, rgba(255,255,255,.38) 1px, transparent 1px),
    linear-gradient(rgba(255,255,255,.38) 1px, transparent 1px),
    linear-gradient(135deg, #c9151b, #171717);
  background-size:42px 42px, 42px 42px, auto;
  box-shadow:var(--shadow-lg);
  overflow:hidden;
}
.auth-illustration::before{
  content:"";
  position:absolute;
  inset:12%;
  border:3px solid rgba(255,255,255,.72);
  border-radius:18px;
}
.auth-illustration::after{
  content:"";
  position:absolute;
  left:50%;
  top:50%;
  width:88px;
  height:88px;
  transform:translate(-50%, -50%);
  border:3px solid rgba(255,255,255,.72);
  border-radius:50%;
}
.auth-feature-grid{
  display:grid;
  grid-template-columns:repeat(2, minmax(0, 1fr));
  gap:1rem;
}
.auth-feature-card{
  display:flex;
  align-items:center;
  gap:.85rem;
  padding:1rem;
  border:1px solid rgba(201,21,27,.12);
  border-radius:16px;
  background:rgba(255,255,255,.76);
  box-shadow:var(--shadow-sm);
}
.auth-feature-card i{
  width:42px;
  height:42px;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  border-radius:12px;
  background:var(--red-soft);
  color:var(--red);
  font-size:1.2rem;
}
.auth-feature-card strong{
  display:block;
  font-size:.95rem;
}
.auth-form-panel{
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:48px;
  background:rgba(255,255,255,.76);
  border-left:1px solid rgba(226,229,234,.75);
  backdrop-filter:blur(18px);
}
.auth-form-panel .auth-card{
  width:100%;
  max-width:520px;
}
.auth-card{
  overflow:hidden;
  border:1px solid rgba(201,21,27,.12);
  border-radius:22px;
  box-shadow:var(--shadow-lg);
}
.auth-card .card-body{padding:2rem;}
.auth-logo{
  width:48px;
  height:48px;
  border-radius:14px;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  background:#fff;
  border:1px solid var(--line);
  box-shadow:var(--shadow-sm);
}
.auth-logo img{
  max-width:34px;
  max-height:34px;
  object-fit:contain;
}
.dashboard-item{
  border:1px solid var(--line);
  border-radius:14px;
  padding:.85rem 1rem;
  background:#fff;
}
.list-group-item{
  border-color:var(--line);
  padding:1rem;
}
.progress{
  background:#edf0f3;
  border-radius:999px;
}
.table{
  --bs-table-bg:transparent;
  --bs-table-border-color:var(--line);
}
.table thead th{
  color:#4b5563;
  font-size:.78rem;
  letter-spacing:.04em;
  text-transform:uppercase;
}
.modal-content{
  border:1px solid var(--line);
  border-radius:18px;
  box-shadow:var(--shadow-lg);
}
.form-check{
  border-color:var(--line) !important;
  border-radius:14px !important;
}
.badge.bg-danger,
.badge.text-bg-danger{background-color:var(--red) !important;}
@media (max-width:767px){
  .app-card,
  .app-card-soft,
  .hero-card,
  .auth-card{border-radius:16px;}
  .auth-card .card-body{padding:1.35rem;}
  .navbar .container{gap:.75rem;}
  .navbar .btn-sm{padding:.35rem .55rem;}
  .display-5{font-size:2.05rem;}
}
@media (max-width:991px){
  .auth-page{
    grid-template-columns:1fr;
  }
  .auth-visual{
    min-height:auto;
    padding:28px 20px 0;
  }
  .auth-visual-title,
  .auth-visual-copy,
  .auth-illustration,
  .auth-feature-grid{
    display:none;
  }
  .auth-brand-mark{
    margin-bottom:1rem;
  }
  .auth-form-panel{
    min-height:auto;
    padding:20px;
    border-left:0;
    background:transparent;
  }
  .auth-form-panel .auth-card{
    max-width:100%;
  }
}
</style>
