<?php
$files = glob('src/Entity/*.php');
foreach ($files as $file) {
    $content = file_get_contents($file);

    // Convert @ORM\Entity to #[ORM\Entity]
    $content = preg_replace('/\/\*\*\s*\* @ORM\\\\Entity\s*\*\//', '#[ORM\\\\Entity]', $content);

    // Convert @ORM\Table to #[ORM\Table]
    $content = preg_replace('/\/\*\*\s*\* @ORM\\\\Table\(([^)]+)\)\s*\*\//', '#[ORM\\\\Table($1)]', $content);

    // Convert @ORM\Id
    $content = preg_replace('/\/\*\*\s*\* @ORM\\\\Id\s*\*\//', '#[ORM\\\\Id]', $content);

    // Convert @ORM\GeneratedValue
    $content = preg_replace('/\/\*\*\s*\* @ORM\\\\GeneratedValue\s*\*\//', '#[ORM\\\\GeneratedValue]', $content);

    // Convert @ORM\Column annotations - more specific pattern
    $content = preg_replace('/\/\*\*\s*\* @ORM\\\\Column\(([^)]+)\)\s*\*\//', '#[ORM\\\\Column($1)]', $content);

    // Also handle multi-line @ORM\Column
    $content = preg_replace('/\/\*\*\s*\* @ORM\\\\Column\(([^)]+)\)\s*\n\s*\*\//', '#[ORM\\\\Column($1)]', $content);

    file_put_contents($file, $content);
}
echo 'Done';
