import re

with open('includes/sidebar.php', 'r', encoding='utf-8') as f:
    content = f.read()

# Pattern 1: resident iso_evaluation link
pattern1 = r'\s*<a href="<\?= base_url\(\'iso_evaluation/index\.php\'\) \?>".*?Rate System Quality \(ISO\)</span>\s*</a>'
content = re.sub(pattern1, '', content, flags=re.DOTALL)

# Pattern 2: staff system evaluation header and link
pattern2 = r'\s*<div[^>]*>\s*System Evaluation\s*</div>\s*<a href="<\?= base_url\(\'iso_evaluation/index\.php\'\) \?>".*?ISO 25010 Quality Rating</span>\s*</a>'
content = re.sub(pattern2, '', content, flags=re.DOTALL)

with open('includes/sidebar.php', 'w', encoding='utf-8') as f:
    f.write(content)

print("includes/sidebar.php cleaned successfully!")

