/**
 * Portfolio contact form -> Gmail inbox + Google Sheet log
 * Runs on adarshpsseo@gmail.com, so emails are sent FROM your own account TO your own
 * account and land in the Inbox (not Spam). Free: up to ~100 emails/day.
 *
 * SETUP (signed in as adarshpsseo@gmail.com):
 *  1. Create a Google Sheet named "Portfolio Inquiries".
 *  2. In the Sheet: Extensions > Apps Script. Delete the sample code, paste this file, Save.
 *  3. Deploy > New deployment > Select type: Web app
 *       Execute as:      Me (adarshpsseo@gmail.com)
 *       Who has access:  Anyone
 *     Click Deploy > Authorize access > choose the account > Advanced > Go to project > Allow.
 *  4. Copy the Web app URL (ends in /exec) and paste it into GOOGLE_SCRIPT_URL in index.html.
 *
 * If you edit this code later: Deploy > Manage deployments > Edit (pencil) > Version: New version > Deploy.
 * (The URL stays the same.)
 */

const RECIPIENT = 'adarshpsseo@gmail.com';
const SHEET_NAME = 'Inquiries';
const MAX_PER_EMAIL_PER_10_MIN = 3;

const ALLOWED_INQUIRIES = [
  'SEO Consultation / Freelance',
  'Full-Time SEO Analyst Role',
  'Agency Collaboration',
  'Website SEO Audit Request',
  'Professional Networking'
];

function doPost(e) {
  try {
    const raw = (e && e.postData && e.postData.contents) || '{}';
    let d;
    try {
      d = JSON.parse(raw);
    } catch (err) {
      d = (e && e.parameter) || {};
    }

    // Honeypot: bots fill this hidden field. Pretend success, do nothing.
    if (String(d.company_website || '').trim() !== '') {
      return json_({ success: true, message: 'Thank you! Your inquiry has been received successfully.' });
    }

    const name = oneLine_(d.name, 100);
    const email = oneLine_(d.email, 150);
    let inquiry = oneLine_(d.inquiry, 60);
    const website = oneLine_(d.website, 300);
    const message = String(d.message || '').trim().slice(0, 5000);
    if (ALLOWED_INQUIRIES.indexOf(inquiry) === -1) inquiry = 'General Inquiry';

    if (!name || !email || !message) {
      return json_({ success: false, message: 'Please fill in your name, email address, and message.' });
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return json_({ success: false, message: 'Please enter a valid email address.' });
    }

    // Simple flood protection per sender email
    const cache = CacheService.getScriptCache();
    const key = 'rl_' + email.toLowerCase();
    const count = Number(cache.get(key) || 0);
    if (count >= MAX_PER_EMAIL_PER_10_MIN) {
      return json_({ success: false, message: 'Too many messages in a short time. Please try again in a few minutes.' });
    }
    cache.put(key, String(count + 1), 600);

    const subject = 'New Portfolio Inquiry: ' + inquiry + ' (' + name + ')';
    const sentAt = Utilities.formatDate(new Date(), 'Asia/Kolkata', 'dd MMM yyyy, HH:mm');

    const htmlBody =
      '<h2 style="margin:0 0 12px;font-family:Arial,sans-serif;">New Portfolio Inquiry</h2>' +
      '<table cellpadding="6" cellspacing="0" border="0" style="font-family:Arial,sans-serif;font-size:14px;">' +
      row_('Name', name) +
      row_('Email', email) +
      row_('Inquiry Type', inquiry) +
      row_('Website URL', website || 'Not provided') +
      row_('Received', sentAt + ' IST') +
      '</table>' +
      '<hr style="margin:16px 0;border:none;border-top:1px solid #e2e8f0;">' +
      '<p style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;">' +
      esc_(message).replace(/\n/g, '<br>') +
      '</p>' +
      '<p style="font-family:Arial,sans-serif;font-size:12px;color:#64748b;">Reply to this email to answer ' + esc_(name) + ' directly.</p>';

    const textBody =
      'New Portfolio Inquiry\n----------------------------------------\n' +
      'Name:         ' + name + '\n' +
      'Email:        ' + email + '\n' +
      'Inquiry Type: ' + inquiry + '\n' +
      'Website URL:  ' + (website || 'Not provided') + '\n' +
      'Received:     ' + sentAt + ' IST\n\n' +
      'Message:\n' + message + '\n';

    MailApp.sendEmail({
      to: RECIPIENT,
      subject: subject,
      body: textBody,
      htmlBody: htmlBody,
      replyTo: email,
      name: 'Portfolio Contact Form'
    });

    // Log to the Sheet (never blocks the email)
    try {
      logToSheet_([new Date(), name, email, inquiry, website, message]);
    } catch (logErr) {
      console.error('Sheet log failed: ' + logErr);
    }

    return json_({
      success: true,
      message: 'Thank you! Your inquiry has been received successfully. I will get back to you within 24 hours.'
    });
  } catch (err) {
    console.error('Contact form error: ' + err);
    return json_({ success: false, message: 'Sorry, your message could not be sent right now. Please try again shortly.' });
  }
}

// Opening the URL in a browser shows this (handy to confirm the deployment works)
function doGet() {
  return json_({ success: true, message: 'Portfolio contact form endpoint is live.' });
}

function logToSheet_(values) {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  if (!ss) return;
  let sheet = ss.getSheetByName(SHEET_NAME);
  if (!sheet) {
    sheet = ss.insertSheet(SHEET_NAME);
    sheet.appendRow(['Received', 'Name', 'Email', 'Inquiry Type', 'Website', 'Message']);
    sheet.setFrozenRows(1);
  }
  sheet.appendRow(values);
}

function json_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}

function oneLine_(v, max) {
  return String(v || '').replace(/[\r\n\t]+/g, ' ').trim().slice(0, max);
}

function esc_(s) {
  return String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function row_(label, value) {
  return '<tr><td><strong>' + esc_(label) + ':</strong></td><td>' + esc_(value) + '</td></tr>';
}
