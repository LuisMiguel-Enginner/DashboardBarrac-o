<?php $requiresAuth=false; include __DIR__.'/includes/header.php'; ?>
<div class="row center">
  <div class="panel narrow">
    <div class="branding">
      <img src="/dashboard barracão/assets/img/chip2.png" alt="Chiptronic">
    </div>
    <h2>Entrar</h2>
    <?php if (!empty($_GET['sucesso'])) { ?>
      <div class="task"><div class="title">Cadastro realizado. Faça login.</div></div>
    <?php } ?>
    <?php if (!empty($_GET['erro'])) { ?>
      <div class="task"><div class="title">Login inválido</div></div>
    <?php } ?>
    <form class="form compact" method="post" action="/dashboard barracão/auth.php">
      <label>E-mail corporativo</label>
      <input type="email" name="email" placeholder="usuario@injetron ou usuario@chiptronic" required>
      <label>Senha</label>
      <input type="password" name="password" placeholder="Sua senha" required>
      <div class="actions center">
        <button type="submit" class="btn cta">Entrar</button>
      </div>
    </form>
    <div class="actions center">
      <a class="btn" href="/dashboard barracão/register.php">Não tem conta? Cadastre-se</a>
    </div>
  </div>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
