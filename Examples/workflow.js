// Hai buổi học có thể nối tiếp nhau ở cùng một mốc giờ.
function minutes(time) {
  const [hour, minute] = time.split(":").map(Number);
  return hour * 60 + minute;
}

function duration(entry) {
  return minutes(entry.end) - minutes(entry.start);
}

function validateSession(candidate, others) {
  const clock = /^([01]\d|2[0-3]):[0-5]\d$/;
  if (!clock.test(candidate.start) || !clock.test(candidate.end)) {
    return "Hãy nhập giờ và phút hợp lệ.";
  }
  if (duration(candidate) <= 0) return "Giờ kết thúc phải sau giờ bắt đầu trong cùng ngày.";
  const conflict = others.find(entry =>
    entry.day === candidate.day && entry.start < candidate.end && candidate.start < entry.end
  );
  if (conflict) return "Trùng buổi học " + conflict.start + " – " + conflict.end + ". Hãy chọn giờ khác.";
  return "";
}

function totalMinutes(entries) {
  return entries.reduce((total, entry) => total + duration(entry), 0);
}

if (typeof module !== "undefined") module.exports = { validateSession, totalMinutes };
