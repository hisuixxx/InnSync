const fs = require('fs');
const path = require('path');

// Read the cashier.php file
const filePath = 'c:\\laragon\\www\\InnSync\\public\\cashier.php';
const content = fs.readFileSync(filePath, 'utf8');

// Extract script
const scriptMatch = content.match(/<script>([\s\S]*?)<\/script>/);
if (!scriptMatch) {
  console.log('No script found');
  process.exit(1);
}

const script = scriptMatch[1];
const lines = script.split('\n');

// Find the unclosed string
let stringChar = null;
let stringStartLine = -1;

for (let i = 0; i < lines.length; i++) {
  const line = lines[i];
  
  for (let j = 0; j < line.length; j++) {
    const char = line[j];
    const escaped = j > 0 && line[j-1] === '\\';
    
    if ((char === '"' || char === "'" || char === '`') && !escaped) {
      if (stringChar === char) {
        stringChar = null;
      } else if (!stringChar) {
        stringChar = char;
        stringStartLine = i;
      }
    }
  }
}

if (stringChar) {
  const lineNum = stringStartLine + 1;
  const problematicLine = lines[stringStartLine];
  console.log(`Unclosed string '${stringChar}' found at line ${lineNum}:`);
  console.log(problematicLine.substring(0, 120));
  console.log('Full line:', problematicLine);
  
  // Show context
  if (stringStartLine > 0) {
    console.log('Previous line:', lines[stringStartLine - 1].substring(0, 80));
  }
  if (stringStartLine < lines.length - 1) {
    console.log('Next line:', lines[stringStartLine + 1].substring(0, 80));
  }
} else {
  console.log('No unclosed strings found');
  
  // Try to parse to see other errors
  try {
    new Function(script);
    console.log('Script is valid JavaScript');
  } catch (e) {
    console.log('Parse error:', e.message);
  }
}
