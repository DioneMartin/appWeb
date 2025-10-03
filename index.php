<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/src/QueryEngine.php';

$config = require __DIR__.'/config.php';
$engine = new QueryEngine($config);

$results = null;
$error = null;
$debug_sql = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
    $engine = new QueryEngine($config);
    $data = $engine->run($_POST['query']);

    $results = $data['results'];
    $debug_sql = $data['debug_sql'];
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Buscador Northwind</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <h1>Lenguaje de Consulta</h1>
    <form method="post">
        <input type="text" name="query" value="<?php echo htmlspecialchars($_POST['query'] ?? '', ENT_QUOTES); ?>">
        <button type="submit">Buscar</button>
    </form>

    <?php if ($error): ?>
        <p style="color:red;">Error: <?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if ($debug_sql): ?>
        <h3>SQL generado</h3>
        <pre><?php echo htmlspecialchars($debug_sql['sql']); ?></pre>
    <?php endif; ?>

    <?php if ($results): ?>
        <h3>Resultados</h3>
        <div class="table-container">
            <table>
                <tr>
                    <?php foreach (array_keys($results[0]) as $col): ?>
                        <th><?php echo htmlspecialchars($col); ?></th>
                    <?php endforeach; ?>
                </tr>
                <?php foreach ($results as $row): ?>
                    <tr>
                        <?php foreach ($row as $v): ?>
                            <td><?php echo htmlspecialchars($v); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</body>
</html>

