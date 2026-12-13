// Receipt scanning: OCR runs in the browser with Tesseract.js, then the server parses the text.
const input = document.getElementById('receipt');
const preview = document.getElementById('preview');
const progress = document.getElementById('progress');
const result = document.getElementById('result');
const csrf = document.querySelector('meta[name="csrf-token"]').content;

input.addEventListener('change', async () => {
  const file = input.files[0];
  if (!file) return;
  preview.src = URL.createObjectURL(file);
  preview.hidden = false;
  result.hidden = true;
  progress.hidden = false;
  progress.textContent = 'Loading the text reader...';
  try {
    const { data } = await Tesseract.recognize(file, 'eng', {
      logger: (m) => { if (m.status === 'recognizing text') progress.textContent = `Reading receipt... ${Math.round(m.progress * 100)}%`; },
    });
    progress.textContent = 'Picking out the details...';
    const res = await fetch('/receipts/parse', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ text: data.text }),
    });
    if (!res.ok) throw new Error('Could not parse the receipt');
    const parsed = await res.json();
    document.getElementById('r-merchant').textContent = parsed.merchant ?? 'Not found';
    document.getElementById('r-date').textContent = parsed.date ?? 'Not found';
    document.getElementById('r-total').textContent = parsed.total ?? 'Not found';
    document.getElementById('r-text').textContent = data.text;
    document.getElementById('r-create').href = parsed.create_url;
    progress.hidden = true;
    result.hidden = false;
  } catch (e) {
    progress.textContent = `${e.message}. Try a sharper, well-lit photo.`;
  }
});
