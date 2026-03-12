<?php $requiresAuth=true; include __DIR__.'/includes/header.php'; ?>
<div class="row center">
  <div class="panel narrow">
    <div class="branding">
      <img src="/dashboard barracão/assets/img/chiptronic.png" alt="Chiptronic">
    </div>
    <h2>Relatórios</h2>
    <div class="form compact">
      <label>Selecione o período</label>
      <input type="date" value="<?php echo date('Y-m-01'); ?>">
      <input type="date" value="<?php echo date('Y-m-d'); ?>">
      <div class="actions center">
        <a class="btn cta" href="#">Gerar PDF</a>
      </div>
    </div>
  </div>
<?php include __DIR__.'/includes/footer.php'; ?>
