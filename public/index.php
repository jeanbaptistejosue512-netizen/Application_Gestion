<?php
require_once __DIR__.'/../app/bootstrap.php';
$r=(string)($_GET['r']??(empty($_SESSION['uid'])?'login':'dashboard'));
$routes=['login','dashboard','clients','products','stock','employees','sales','invoices','expenses','payroll','reports','users','audit','logout'];
if(!in_array($r,$routes,true)) $r='dashboard';
if($r==='logout'){auth();audit('Déconnexion');$_SESSION=[];session_destroy();go('login');}

if ($r === 'login') {
    if (!empty($_SESSION['uid'])) {
        go('dashboard');
    }

    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();

        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        try {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Adresse e-mail invalide.';
            } else {
                $q = db()->prepare(
                    'SELECT id, name, email, password_hash, role, active
                     FROM users
                     WHERE email = ?
                     LIMIT 1'
                );

                $q->execute([$email]);
                $u = $q->fetch();

                if (!$u) {
                    $error = 'Cette adresse e-mail n’existe pas dans la base de données.';
                } elseif ((int)$u['active'] !== 1) {
                    $error = 'Ce compte utilisateur est désactivé.';
                } elseif (!password_verify($password, $u['password_hash'])) {
                    $error = 'Le mot de passe ne correspond pas à ce compte.';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['uid'] = (int)$u['id'];
                    $_SESSION['uname'] = $u['name'];
                    $_SESSION['role'] = $u['role'];

                    audit('Connexion');
                    go('dashboard');
                }
            }
        } catch (Throwable $e) {
            error_log('Gestion Pro Login: ' . $e->getMessage());
            $error = 'Erreur technique lors de la connexion à la base de données.';
        }
    }
    ?>
    <!doctype html>
    <html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Connexion · Gestion Pro</title>
        <link rel="stylesheet" href="assets/app.css">
    </head>
    <body class="login-page">
        <div class="login-decoration"></div>

        <form class="login-card" method="post" action="?r=login">
            <a class="brand login-brand" href="#">
                <span class="brand-mark">G</span>
                <span>GESTION <b>PRO</b><small>BUSINESS SUITE</small></span>
            </a>

            <div class="login-kicker">VOTRE ESPACE DE GESTION</div>
            <h1>Bon retour.</h1>
            <p class="login-sub">
                Connectez-vous pour accéder à votre espace de travail.
            </p>

            <?php
            if ($error) {
                echo '<div class="alert alert-error">' . e($error) . '</div>';
            }
            ?>

            <input type="hidden" name="_csrf" value="<?= e(csrf()) ?>">

            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    placeholder="nom@entreprise.com"
                    autocomplete="off"
                    required
                >
            </div>

            <div class="field">
                <label for="password">Mot de passe</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    placeholder="Votre mot de passe"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button class="btn btn-primary btn-block" type="submit">
                Se connecter <span>→</span>
            </button>

            <div class="login-foot">
                Accès sécurisé • Application locale
            </div>
        </form>
    </body>
    </html>
    <?php
    exit;
}

$permissions=['payroll'=>'admin','users'=>'admin','audit'=>'admin']; permit($permissions[$r]??$r);
$titles=['dashboard'=>'Vue générale','clients'=>'Gestion des clients','products'=>'Catalogue produits','stock'=>'Mouvements de stock','employees'=>'Gestion des employés','sales'=>'Gestion des ventes','invoices'=>'Facturation','expenses'=>'Dépenses','payroll'=>'Gestion de la paie','reports'=>'Rapports financiers','users'=>'Comptes utilisateurs','audit'=>'Journal d’activité'];
$title=$titles[$r]??'Gestion Pro';
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf(); $pdo=null;
    try{
        switch($r){
            case 'clients':
                $name=trim($_POST['name']??''); if($name==='') throw new RuntimeException('Le nom du client est obligatoire.');
                $q=db()->prepare('INSERT INTO clients(name,email,phone) VALUES(?,?,?)');$q->execute([$name,trim($_POST['email']??'')?:null,trim($_POST['phone']??'')?:null]);audit('Ajout client',$name);break;
            case 'products':
                $name=trim($_POST['name']??'');$price=(float)($_POST['price']??-1);$stock=(int)($_POST['stock']??-1);$min=(int)($_POST['min_stock']??0);
                if($name===''||$price<0||$stock<0||$min<0)throw new RuntimeException('Vérifiez le nom, le prix et les quantités.');
                $q=db()->prepare('INSERT INTO products(sku,name,price,stock,min_stock) VALUES(?,?,?,?,?)');$q->execute([trim($_POST['sku']??'')?:null,$name,$price,$stock,$min]);audit('Ajout produit',$name);break;
            case 'employees':
                $name=trim($_POST['name']??'');$salary=(float)($_POST['salary']??-1);if($name===''||$salary<0)throw new RuntimeException('Vérifiez le nom et le salaire.');
                $q=db()->prepare('INSERT INTO employees(name,job,phone,salary) VALUES(?,?,?,?)');$q->execute([$name,trim($_POST['job']??''),trim($_POST['phone']??''),$salary]);audit('Ajout employé',$name);break;
            case 'sales':
                $pdo=db();$pdo->beginTransaction();$client=(int)($_POST['client_id']??0)?:null;$pids=$_POST['product_id']??[];$qtys=$_POST['quantity']??[];if(!is_array($pids)||!is_array($qtys))throw new RuntimeException('Lignes de vente invalides.');
                $quantities=[];$total=0;$items=[];
                foreach($pids as $i=>$raw){$pid=(int)$raw;$qty=(int)($qtys[$i]??0);if($pid<1||$qty<1)continue;$quantities[$pid]=($quantities[$pid]??0)+$qty;}
                foreach($quantities as $pid=>$qty){$q=$pdo->prepare('SELECT * FROM products WHERE id=? FOR UPDATE');$q->execute([$pid]);$p=$q->fetch();if(!$p||(int)$p['stock']<$qty)throw new RuntimeException('Stock insuffisant ou produit introuvable : '.($p['name']??'#'.$pid));$items[]=['p'=>$p,'qty'=>$qty];$total+=(float)$p['price']*$qty;}
                if(!$items)throw new RuntimeException('Ajoutez au moins un produit à la vente.');
                $q=$pdo->prepare('INSERT INTO sales(client_id,total,status) VALUES(?,?,?)');$q->execute([$client,$total,$_POST['status']==='en attente'?'en attente':'payée']);$saleId=(int)$pdo->lastInsertId();
                foreach($items as $it){$p=$it['p'];$qty=$it['qty'];$line=(float)$p['price']*$qty;$pdo->prepare('INSERT INTO sale_items(sale_id,product_id,quantity,unit_price,line_total) VALUES(?,?,?,?,?)')->execute([$saleId,$p['id'],$qty,$p['price'],$line]);$pdo->prepare('UPDATE products SET stock=stock-? WHERE id=?')->execute([$qty,$p['id']]);$pdo->prepare("INSERT INTO stock_movements(product_id,movement_type,quantity,reference,notes,user_id) VALUES(?,'sortie',?,?,?,?)")->execute([$p['id'],$qty,'Vente #'.$saleId,'Sortie automatique de vente',$_SESSION['uid']]);}
                $pdo->commit();audit('Vente enregistrée','#'.$saleId.' / '.money($total));break;
            case 'stock':
                $pdo=db();$pdo->beginTransaction();$pid=(int)($_POST['product_id']??0);$qty=(int)($_POST['quantity']??0);$type=(string)($_POST['movement_type']??'');if($qty<1||!in_array($type,['entrée','sortie','ajustement'],true))throw new RuntimeException('Mouvement de stock invalide.');
                $q=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');$q->execute([$pid]);$p=$q->fetch();if(!$p)throw new RuntimeException('Produit introuvable.');$new=$type==='entrée'?(int)$p['stock']+$qty:($type==='sortie'?(int)$p['stock']-$qty:$qty);if($new<0)throw new RuntimeException('Stock insuffisant pour cette sortie.');$pdo->prepare('UPDATE products SET stock=? WHERE id=?')->execute([$new,$pid]);$pdo->prepare('INSERT INTO stock_movements(product_id,movement_type,quantity,reference,notes,user_id) VALUES(?,?,?,?,?,?)')->execute([$pid,$type,$qty,trim($_POST['reference']??''),trim($_POST['notes']??''),$_SESSION['uid']]);$pdo->commit();audit('Mouvement de stock',$type.' produit #'.$pid);break;
            case 'expenses':
                $amount=(float)($_POST['amount']??0);if($amount<=0)throw new RuntimeException('Le montant doit être supérieur à zéro.');$q=db()->prepare('INSERT INTO expenses(category,description,amount,expense_date) VALUES(?,?,?,?)');$q->execute([trim($_POST['category']),trim($_POST['description']),$amount,$_POST['expense_date']]);audit('Dépense enregistrée',trim($_POST['description']));break;
            case 'payroll':
                $gross=(float)($_POST['gross_amount']??0);$ded=(float)($_POST['deductions']??0);if($gross<0||$ded<0||$ded>$gross)throw new RuntimeException('Vérifiez le salaire brut et les retenues.');$q=db()->prepare('INSERT INTO payroll(employee_id,period_month,gross_amount,deductions,paid_at,status) VALUES(?,?,?,?,?,?)');$q->execute([(int)$_POST['employee_id'],$_POST['period_month'],$gross,$ded,$_POST['paid_at']?:null,$_POST['status']]);audit('Paie enregistrée','Employé #'.$_POST['employee_id']);break;
            case 'invoices':
                $sale=(int)$_POST['sale_id'];$q=db()->prepare('SELECT id FROM sales WHERE id=?');$q->execute([$sale]);if(!$q->fetch())throw new RuntimeException('Vente introuvable.');$number='GP-'.date('Ymd').'-'.str_pad((string)$sale,5,'0',STR_PAD_LEFT);$q=db()->prepare('INSERT INTO invoices(sale_id,invoice_number,issued_at,due_at,status) VALUES(?,?,?,?,?)');$q->execute([$sale,$number,$_POST['issued_at'],$_POST['due_at']?:null,$_POST['status']]);audit('Facture créée',$number);break;
            case 'users':
                $pw=(string)($_POST['password']??'');$email=filter_var($_POST['email']??'',FILTER_VALIDATE_EMAIL);if(strlen($pw)<12||!$email)throw new RuntimeException('Adresse e-mail invalide ou mot de passe inférieur à 12 caractères.');if(!in_array($_POST['role']??'', ['admin','manager'],true))throw new RuntimeException('Rôle invalide.');$q=db()->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');$q->execute([trim($_POST['name']),$email,password_hash($pw,PASSWORD_DEFAULT),$_POST['role']]);audit('Création utilisateur',$email);break;
            default: throw new RuntimeException('Cette action n’est pas disponible.');
        }
        if($pdo instanceof PDO&&$pdo->inTransaction())$pdo->commit();flash('Enregistrement effectué avec succès.');
    }catch(Throwable $ex){if($pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();$msg=$ex instanceof PDOException?'Impossible d’enregistrer : vérifiez les données, les doublons et la structure de la base.':$ex->getMessage();flash($msg,'err');}
    go($r);
}
layout_start($title,$r);
if($r==='dashboard'){
    $clients=(int)db()->query('SELECT COUNT(*) FROM clients')->fetchColumn();$products=(int)db()->query('SELECT COUNT(*) FROM products')->fetchColumn();$employees=(int)db()->query('SELECT COUNT(*) FROM employees')->fetchColumn();$revenue=(float)db()->query("SELECT COALESCE(SUM(total),0) FROM sales WHERE status='payée'")->fetchColumn();$expenses=(float)db()->query('SELECT COALESCE(SUM(amount),0) FROM expenses')->fetchColumn();$low=db()->query('SELECT name,stock,min_stock FROM products WHERE stock<=min_stock ORDER BY stock ASC LIMIT 8')->fetchAll();
    echo '<div class="welcome-banner"><div><span class="banner-kicker">VOTRE ENTREPRISE, EN UN COUP D’ŒIL</span><h2>Bonjour '.e($_SESSION['uname']).' 👋</h2><p>Voici le résumé de votre activité et les informations à surveiller.</p></div><div class="banner-date">'.date('l d F Y').'</div></div>';
    echo '<div class="stat-grid"><article class="stat-card"><div class="stat-top"><span>Clients</span><span class="stat-icon icon-blue">♙</span></div><strong>'.$clients.'</strong><small>Clients enregistrés</small></article><article class="stat-card"><div class="stat-top"><span>Produits</span><span class="stat-icon icon-gold">▦</span></div><strong>'.$products.'</strong><small>Références catalogue</small></article><article class="stat-card"><div class="stat-top"><span>Employés</span><span class="stat-icon icon-green">♧</span></div><strong>'.$employees.'</strong><small>Personnel enregistré</small></article><article class="stat-card"><div class="stat-top"><span>Ventes encaissées</span><span class="stat-icon icon-purple">↗</span></div><strong class="stat-money">'.money($revenue).'</strong><small>Chiffre d’affaires cumulé</small></article></div>';
    $monthly=db()->query("SELECT DATE_FORMAT(sale_date,'%Y-%m') period,SUM(total) total FROM sales WHERE status='payée' AND sale_date>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH) GROUP BY period ORDER BY period")->fetchAll();$labels=array_column($monthly,'period');$values=array_map('floatval',array_column($monthly,'total'));
    echo '<div class="dashboard-grid"><section class="panel chart-panel"><div class="panel-heading"><div><h3>Performance des ventes</h3><p>Évolution mensuelle des ventes encaissées</p></div><span class="subtle-badge">6 derniers mois</span></div><div class="chart-bars">';$max=max($values?:[1]);if(!$values){echo '<div class="chart-empty">Les ventes apparaîtront ici après vos premiers enregistrements.</div>';}else{foreach($values as $i=>$v){$height=max(5,(int)($v/$max*100));echo '<div class="bar-column"><div class="bar-value">'.e(number_format($v,0,',',' ')).'</div><div class="bar" style="height:'.$height.'%"></div><small>'.e($labels[$i]).'</small></div>';}}echo '</div></section><section class="panel quick-panel"><div class="panel-heading"><div><h3>Actions rapides</h3><p>Accédez aux tâches courantes</p></div></div><a class="quick-action" href="?r=sales"><span class="quick-icon">＋</span><span><b>Enregistrer une vente</b><small>Vendre et mettre à jour le stock</small></span><i>→</i></a><a class="quick-action" href="?r=products"><span class="quick-icon">▦</span><span><b>Ajouter un produit</b><small>Compléter le catalogue</small></span><i>→</i></a><a class="quick-action" href="?r=clients"><span class="quick-icon">♙</span><span><b>Ajouter un client</b><small>Créer une fiche client</small></span><i>→</i></a></section></div>';
    echo '<section class="panel"><div class="panel-heading"><div><h3>Alertes de stock</h3><p>Produits au niveau minimum ou en rupture</p></div><a class="text-link" href="?r=stock">Gérer le stock →</a></div>';
    if(!$low)echo '<div class="empty-inline">✓ Aucun produit sous le seuil d’alerte.</div>';else{echo '<div class="low-stock-list">';foreach($low as $p){$zero=(int)$p['stock']===0;echo '<div class="low-stock-item"><span class="stock-indicator '.($zero?'zero':'').'">!</span><b>'.e($p['name']).'</b><span class="stock-qty">'.(int)$p['stock'].' en stock</span><span class="stock-threshold">Seuil : '.(int)$p['min_stock'].'</span></div>'; }echo '</div>'; }echo '</section>';
}elseif($r==='clients'){
    page_title('Répertoire clients','Centralisez les coordonnées de vos clients.');form_open();input_field('Nom complet','name');input_field('Adresse e-mail','email','email','');input_field('Téléphone','phone');echo '</div><button class="btn btn-primary">＋ Ajouter le client</button></form></div>';
    $rows=db()->query('SELECT name,email,phone,created_at FROM clients ORDER BY id DESC')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['name']),e($x['email']?:'—'),e($x['phone']?:'—'),e(date('d/m/Y',strtotime($x['created_at'])))];table_view(['Nom','E-mail','Téléphone','Date d’ajout'],$out);
}elseif($r==='products'){
    page_title('Catalogue produits','Suivez vos références, vos prix et vos niveaux de stock.');form_open();input_field('Référence / SKU','sku');input_field('Nom du produit','name');input_field('Prix de vente','price','number','min="0" step="0.01"');input_field('Stock initial','stock','number','min="0" step="1"');input_field('Seuil d’alerte','min_stock','number','min="0" step="1" value="5"');echo '</div><button class="btn btn-primary">＋ Ajouter le produit</button></form></div>';
    $rows=db()->query('SELECT sku,name,price,stock,min_stock FROM products ORDER BY id DESC')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['sku']?:'—'),e($x['name']),e(money($x['price'])),e($x['stock']),'<span class="status-tag '.((int)$x['stock']<=(int)$x['min_stock']?'tag-warning':'tag-ok').'">'.((int)$x['stock']<=(int)$x['min_stock']?'Stock faible':'Disponible').'</span>'];table_view(['SKU','Produit','Prix','Stock','État'],$out);
}elseif($r==='employees'){
    page_title('Équipe et personnel','Enregistrez les informations professionnelles de vos employés.');form_open();input_field('Nom complet','name');input_field('Fonction','job');input_field('Téléphone','phone');input_field('Salaire mensuel','salary','number','min="0" step="0.01"');echo '</div><button class="btn btn-primary">＋ Ajouter l’employé</button></form></div>';
    $rows=db()->query('SELECT name,job,phone,salary FROM employees ORDER BY id DESC')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['name']),e($x['job']?:'—'),e($x['phone']?:'—'),e(money($x['salary']))];table_view(['Nom','Fonction','Téléphone','Salaire mensuel'],$out);
}elseif($r==='sales'){
    page_title('Point de vente','Une vente peut contenir plusieurs produits. Le stock est déduit automatiquement.');$products=db()->query('SELECT id,name,price,stock FROM products WHERE stock>0 ORDER BY name')->fetchAll();$clients=db()->query('SELECT id,name FROM clients ORDER BY name')->fetchAll();
    echo '<div class="panel form-panel"><form method="post" id="saleForm"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><div class="form-grid"><div class="field"><label>Client</label><select name="client_id"><option value="0">Client comptoir</option>';foreach($clients as $c)echo '<option value="'.(int)$c['id'].'">'.e($c['name']).'</option>';echo '</select></div><div class="field"><label>Statut de la vente</label><select name="status"><option value="payée">Payée</option><option value="en attente">En attente</option></select></div></div><div class="sale-lines-head"><h3>Articles</h3><button type="button" class="btn btn-secondary btn-small" id="addSaleLine">＋ Ajouter une ligne</button></div><div id="saleLines">';if($products){echo '<div class="sale-line"><select name="product_id[]" required>';foreach($products as $p)echo '<option value="'.(int)$p['id'].'" data-price="'.e($p['price']).'" data-stock="'.(int)$p['stock'].'">'.e($p['name']).' · '.money($p['price']).' · stock '.(int)$p['stock'].'</option>';echo '</select><input type="number" name="quantity[]" min="1" value="1" required><button type="button" class="remove-line" aria-label="Supprimer">×</button></div>';}else echo '<p class="empty-inline">Aucun produit disponible. Ajoutez d’abord un produit avec du stock.</p>';echo '</div><div class="sale-total"><span>Total estimé</span><strong id="saleTotal">—</strong></div><button class="btn btn-primary" '.(!$products?'disabled':'').'>Valider la vente</button></form></div>';
    $rows=db()->query('SELECT s.id,c.name client,s.sale_date,s.total,s.status FROM sales s LEFT JOIN clients c ON c.id=s.client_id ORDER BY s.id DESC LIMIT 100')->fetchAll();$out=[];foreach($rows as $x)$out[]=['#'.(int)$x['id'],e($x['client']?:'Client comptoir'),e(date('d/m/Y H:i',strtotime($x['sale_date']))),e(money($x['total'])),'<span class="status-tag '.($x['status']==='payée'?'tag-ok':'tag-warning').'">'.e(ucfirst($x['status'])).'</span>'];table_view(['N°','Client','Date','Total','Statut'],$out);
}elseif($r==='stock'){
    page_title('Mouvements de stock','Enregistrez les entrées, sorties et ajustements avec un historique.');$products=db()->query('SELECT id,name FROM products ORDER BY name')->fetchAll();echo '<div class="panel form-panel"><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><div class="form-grid"><div class="field"><label>Produit</label><select name="product_id" required>';foreach($products as $p)echo '<option value="'.(int)$p['id'].'">'.e($p['name']).'</option>';echo '</select></div>';select_field('Type de mouvement','movement_type',['entrée'=>'Entrée','sortie'=>'Sortie','ajustement'=>'Ajustement']);input_field('Quantité / nouveau stock','quantity','number','min="1"');input_field('Référence','reference');input_field('Notes','notes');echo '</div><button class="btn btn-primary">Enregistrer le mouvement</button></form></div>';
    $rows=db()->query('SELECT p.name,m.movement_type,m.quantity,m.reference,m.notes,m.created_at FROM stock_movements m JOIN products p ON p.id=m.product_id ORDER BY m.id DESC LIMIT 150')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['name']),e(ucfirst($x['movement_type'])),e($x['quantity']),e($x['reference']?:'—'),e($x['notes']?:'—'),e(date('d/m/Y H:i',strtotime($x['created_at'])))];table_view(['Produit','Mouvement','Quantité','Référence','Notes','Date'],$out);
}elseif($r==='expenses'){
    page_title('Suivi des dépenses','Gardez une trace des charges et sorties d’argent.');form_open();input_field('Catégorie','category');input_field('Description','description');input_field('Montant','amount','number','min="0.01" step="0.01"');input_field('Date','expense_date','date','value="'.date('Y-m-d').'"');echo '</div><button class="btn btn-primary">＋ Enregistrer la dépense</button></form></div>';
    $rows=db()->query('SELECT category,description,amount,expense_date FROM expenses ORDER BY expense_date DESC')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['category']),e($x['description']),e(money($x['amount'])),e(date('d/m/Y',strtotime($x['expense_date'])))];table_view(['Catégorie','Description','Montant','Date'],$out);
}elseif($r==='payroll'){
    page_title('Paie des employés','Enregistrez les salaires et consultez le net à payer.');$emps=db()->query('SELECT id,name FROM employees ORDER BY name')->fetchAll();echo '<div class="panel form-panel"><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><div class="form-grid"><div class="field"><label>Employé</label><select name="employee_id" required>';foreach($emps as $p)echo '<option value="'.(int)$p['id'].'">'.e($p['name']).'</option>';echo '</select></div>';input_field('Mois de paie','period_month','month');input_field('Salaire brut','gross_amount','number','min="0" step="0.01"');input_field('Retenues','deductions','number','min="0" step="0.01" value="0"');input_field('Date de paiement','paid_at','date');select_field('Statut','status',['payée'=>'Payée','en attente'=>'En attente']);echo '</div><button class="btn btn-primary">Enregistrer la paie</button></form></div>';
    $rows=db()->query('SELECT e.name,p.period_month,p.gross_amount,p.deductions,(p.gross_amount-p.deductions) net,p.status FROM payroll p JOIN employees e ON e.id=p.employee_id ORDER BY p.id DESC')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['name']),e($x['period_month']),e(money($x['gross_amount'])),e(money($x['deductions'])),e(money($x['net'])),'<span class="status-tag '.($x['status']==='payée'?'tag-ok':'tag-warning').'">'.e(ucfirst($x['status'])).'</span>'];table_view(['Employé','Période','Brut','Retenues','Net','Statut'],$out);
}elseif($r==='invoices'){
    page_title('Facturation','Créez et imprimez des factures à partir des ventes.');form_open();input_field('Numéro de vente','sale_id','number','min="1"');input_field('Date d’émission','issued_at','date','value="'.date('Y-m-d').'"');input_field('Date d’échéance','due_at','date');select_field('Statut','status',['émise'=>'Émise','payée'=>'Payée','en retard'=>'En retard']);echo '</div><button class="btn btn-primary">＋ Créer la facture</button></form></div>';
    $rows=db()->query('SELECT i.invoice_number,s.id sale_id,c.name client,s.total,i.issued_at,i.due_at,i.status FROM invoices i JOIN sales s ON s.id=i.sale_id LEFT JOIN clients c ON c.id=s.client_id ORDER BY i.id DESC')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['invoice_number']),'#'.(int)$x['sale_id'],e($x['client']?:'Client comptoir'),e(money($x['total'])),e($x['issued_at']),e($x['due_at']?:'—'),'<span class="status-tag">'.e(ucfirst($x['status'])).'</span>'];table_view(['Facture','Vente','Client','Total','Émise le','Échéance','Statut'],$out);echo '<div class="print-help">Astuce : utilisez Ctrl + P depuis le navigateur pour imprimer une liste ou l’enregistrer en PDF.</div>';
}elseif($r==='reports'){
    $income=(float)db()->query("SELECT COALESCE(SUM(total),0) FROM sales WHERE status='payée'")->fetchColumn();$expenses=(float)db()->query('SELECT COALESCE(SUM(amount),0) FROM expenses')->fetchColumn();$pay=(float)db()->query("SELECT COALESCE(SUM(gross_amount-deductions),0) FROM payroll WHERE status='payée'")->fetchColumn();$balance=$income-$expenses-$pay;
    page_title('Rapports financiers','Indicateurs cumulés calculés à partir des enregistrements.');echo '<div class="stat-grid report-stats"><article class="stat-card"><span>Revenus encaissés</span><strong>'.money($income).'</strong></article><article class="stat-card"><span>Dépenses</span><strong>'.money($expenses).'</strong></article><article class="stat-card"><span>Paie nette versée</span><strong>'.money($pay).'</strong></article><article class="stat-card"><span>Solde indicatif</span><strong>'.money($balance).'</strong></article></div><div class="notice-info">Ces chiffres sont des indicateurs de gestion. Ils ne remplacent pas une comptabilité certifiée ni le calcul des obligations fiscales.</div>';
    $rows=db()->query("SELECT DATE_FORMAT(sale_date,'%Y-%m') periode,SUM(total) revenus,COUNT(*) nombre FROM sales WHERE status='payée' GROUP BY periode ORDER BY periode DESC")->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['periode']),e(money($x['revenus'])),e($x['nombre'])];table_view(['Période','Revenus','Nombre de ventes'],$out);
}elseif($r==='users'){
    page_title('Comptes et permissions','Réservez les accès administrateur aux personnes de confiance.');echo '<div class="panel form-panel"><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><div class="form-grid">';input_field('Nom complet','name');input_field('Adresse e-mail','email','email');input_field('Mot de passe (12 caractères minimum)','password','password','minlength="12"');select_field('Rôle','role',['manager'=>'Gestionnaire','admin'=>'Administrateur']);echo '</div><button class="btn btn-primary">＋ Créer le compte</button></form></div>';
    $rows=db()->query('SELECT name,email,role,active,created_at FROM users ORDER BY id DESC')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['name']),e($x['email']),e(ucfirst($x['role'])),'<span class="status-tag '.($x['active']?'tag-ok':'tag-warning').'">'.($x['active']?'Actif':'Inactif').'</span>',e(date('d/m/Y',strtotime($x['created_at'])))];table_view(['Nom','E-mail','Rôle','État','Créé le'],$out);
}elseif($r==='audit'){
    page_title('Journal d’activité','Historique des connexions et des opérations importantes.');$rows=db()->query('SELECT u.name,l.action,l.details,l.ip_address,l.created_at FROM audit_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 250')->fetchAll();$out=[];foreach($rows as $x)$out[]=[e($x['name']?:'Système'),e($x['action']),e($x['details']?:'—'),e($x['ip_address']?:'—'),e(date('d/m/Y H:i',strtotime($x['created_at'])))];table_view(['Utilisateur','Action','Détails','Adresse IP','Date'],$out);
}
layout_end();
