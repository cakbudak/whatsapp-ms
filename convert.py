#!/usr/bin/env python3
import os
import re

def convert_annotations(file_path):
    with open(file_path, 'r') as f:
        content = f.read()

    # Convert @ORM\Entity
    content = re.sub(r'/\*\*\s*\* @ORM\\Entity\s*\*/', '#[ORM\\\\Entity]', content)

    # Convert @ORM\Table
    content = re.sub(r'/\*\*\s*\* @ORM\\Table\(([^)]+)\)\s*\*/', '#[ORM\\\\Table(\\1)]', content)

    # Convert @ORM\Id
    content = re.sub(r'/\*\*\s*\* @ORM\\Id\s*\*/', '#[ORM\\\\Id]', content)

    # Convert @ORM\GeneratedValue
    content = re.sub(r'/\*\*\s*\* @ORM\\GeneratedValue\s*\*/', '#[ORM\\\\GeneratedValue]', content)

    # Convert @ORM\Column - handle both single line and multi-line
    content = re.sub(r'/\*\*\s*\* @ORM\\Column\(([^)]+)\)\s*\*/', '#[ORM\\\\Column(\\1)]', content)

    # Remove remaining comment blocks that are now empty
    content = re.sub(r'/\*\*\s*\*/', '', content)

    with open(file_path, 'w') as f:
        f.write(content)

# Process all entity files
entity_dir = 'src/Entity'
for filename in os.listdir(entity_dir):
    if filename.endswith('.php'):
        file_path = os.path.join(entity_dir, filename)
        convert_annotations(file_path)
        print(f'Converted {filename}')

print('All entities converted!')
