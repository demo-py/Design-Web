const form = document.getElementById("demo-form");
form.querySelector("button").disabled = false;
form.addEventListener("submit", (event) => {
  event.preventDefault();
  document.getElementById("form-result").textContent = "Dữ liệu hợp lệ.";
});
