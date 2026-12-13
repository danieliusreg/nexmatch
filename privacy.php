<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
page_header('Privatumo politika');
?>
<div class="card">
  <h1>Privatumo politika</h1>
  <p class="sub">Kokius duomenis renkame ir kam jie naudojami.</p>
  <ul>
    <li><strong>Renkami duomenys:</strong> vardas, pavardė, el. paštas, slaptažodis (saugomas tik kaip užšifruota maiša, ne atviru tekstu), komandos ir turnyrų dalyvavimo duomenys, pateikti rungtynių rezultatai ir komandos logotipas.</li>
    <li><strong>Tikslas:</strong> paskyrų valdymas, turnyrų ir rungtynių organizavimas, rezultatų ir turnyro lentelės rodymas.</li>
    <li><strong>Kam matomi:</strong> jūsų vardas, pavardė ir el. paštas matomi tos pačios komandos nariams; turnyrų dalyviams matomi komandų pavadinimai, kapitonų vardai ir rezultatai.</li>
    <li><strong>Saugojimas:</strong> duomenys saugomi sistemos duomenų bazėje ir tvarkomi tik šios sistemos veikimui.</li>
    <li><strong>Jūsų teisės:</strong> savo vardą, pavardę, el. paštą ir slaptažodį galite keisti profilyje; paskyros pašalinimo galite prašyti administratoriaus.</li>
  </ul>
  <p><a href="javascript:history.back()">&larr; Grįžti</a></p>
</div>
<?php page_footer();
