<?php $requiresAuth=false; include __DIR__.'/includes/header.php'; ?>
<?php
$error = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    $name = trim($_POST['name']??'');
    $email = strtolower(trim($_POST['email']??''));
    $role = strtolower(trim($_POST['role']??''));
    $sector = trim($_POST['sector']??'');
    if(!$name || !$email || !$role || !$sector){ throw new Exception('Preencha todos os campos.'); }
    if(!(str_ends_with($email,'@injetron') || str_ends_with($email,'@chiptronic'))){
      throw new Exception('E-mail deve ser corporativo @injetron ou @chiptronic.');
    }
    $roleMap = ['mecanico'=>'mecanico','supervisor'=>'supervisor','analise'=>'analise'];
    if(!isset($roleMap[$role])){ throw new Exception('Perfil inválido.'); }
    $pdo = barracao_db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120), email VARCHAR(200) UNIQUE NOT NULL, role VARCHAR(32) NOT NULL, sector VARCHAR(120) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    $ins = $pdo->prepare('INSERT INTO users (name,email,role,sector) VALUES (?,?,?,?)');
    $ins->execute([$name,$email,$roleMap[$role],$sector]);
    $_SESSION['user_email'] = $email;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_role'] = $roleMap[$role];
    $_SESSION['user_sector'] = $sector;
    header('Location: /dashboard barracão/index.php');
    exit;
  }catch(Throwable $e){
    $error = $e->getMessage();
  }
}
?>
<div class="row">
  <div class="panel">
    <h2>Cadastro de Usuário</h2>
    <?php if($error){ ?><div class="task"><div class="title"><?php echo htmlspecialchars($error); ?></div></div><?php } ?>
    <form class="form" method="post">
      <label>Nome</label>
      <input type="text" name="name" required placeholder="Seu nome completo">
      <label>E-mail corporativo</label>
      <input type="email" name="email" required placeholder="nome@injetron ou nome@chiptronic">
      <label>Perfil</label>
      <select name="role" required>
        <option value="">Selecione</option>
        <option value="mecanico">Mecânico</option>
        <option value="supervisor">Supervisor</option>
        <option value="analise">Análise total</option>
      </select>
      <label>Setor</label>
      <input type="text" name="sector" required placeholder="Ex.: Injeção, Elétrica, Suspensão">
      <div class="actions">
        <button class="btn cta" type="submit">Cadastrar</button>
      </div>
    </form>
    <div class="list"><li>Já tem acesso? <a class="btn" href="/dashboard barracão/login.php">Entrar</a></li></div>
  </div>
  <div class="panel">
    <h3>Dicas</h3>
    <ul class="list">
      <li>Use sempre o e-mail corporativo</li>
      <li>Mecânico tem acesso às suas O.S. e cronômetro</li>
      <li>Supervisor/Análise visualizam KPIs e relatórios</li>
    </ul>
  </div>
  </div>
<?php include __DIR__.'/includes/footer.php'; ?>
