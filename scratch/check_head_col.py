import os
import subprocess

code = """<?php
require 'includes/functions.php';
$pdo = get_db_connection();
$col = $pdo->query("SHOW COLUMNS FROM households LIKE 'head_name'")->fetch(PDO::FETCH_ASSOC);
echo json_encode($col);
"""
with open('scratch/temp_col.php', 'w') as f:
    f.write(code)

out = subprocess.check_output(['php', 'scratch/temp_col.php'], text=True)
print(out)
if os.path.exists('scratch/temp_col.php'):
    os.remove('scratch/temp_col.php')

