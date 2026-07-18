let loginresult = document.getElementById("loginresult");

function login() {
    let nameInput = document.getElementById("username");
    let lastnameInput = document.getElementById("lastname");
    let passwordInput = document.getElementById("password");
    let emailInput = document.getElementById("email");

    if (!nameInput || !lastnameInput || !passwordInput || !emailInput) {
        return;
    }

    let name = nameInput.value;
    let lastname = lastnameInput.value;
    let password = passwordInput.value;
    let email = emailInput.value;

    if (name === "" || password === "" || email === "" || lastname === "") {
        if (loginresult) {
            loginresult.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <p><strong>Login Failed! </strong>Fields are empty.</p>
            </div>`;
            setTimeout(() => {
                loginresult.innerHTML = "";
            }, 3000);
            loginresult.style.color = "red";
        }
        return;
    }

    fetch("../login/login.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
        },
        body: new URLSearchParams({
            first_name: name,
            last_name: lastname,
            password: password,
            email: email
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (loginresult) {
                loginresult.innerHTML = `
                <div class="alert alert-success alert-dismissible fade show">
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    <strong>Login Successfully!</strong>
                </div>`;
                setTimeout(() => {
                    loginresult.innerHTML = "";
                }, 3000);
            }
            setTimeout(() => {
                window.location.href = "../dashboard/dashboard.php";
            }, 1000);
        } else if (loginresult) {
            loginresult.innerHTML = data.message || `
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <p><strong>Login Failed!</strong></p>
            </div>`;
            setTimeout(() => {
                loginresult.innerHTML = "";
            }, 3000);
        }
    })
    .catch(() => {
        if (loginresult) {
            loginresult.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <p><strong>Login Failed!</strong> Server error.</p>
            </div>`;
            setTimeout(() => {
                loginresult.innerHTML = "";
            }, 3000);
        }
    });
}

let usernameElement = document.getElementById("username");
if (usernameElement && usernameElement.tagName !== "INPUT") {
    let firstName = window.__todoData && window.__todoData.user ? window.__todoData.user.first_name : "";
    let lastName = window.__todoData && window.__todoData.user ? window.__todoData.user.last_name : "";
    if (firstName || lastName) {
        usernameElement.textContent = "Welcome " + firstName + " " + lastName + "!";
    } else {
        usernameElement.textContent = "Welcome User!";
    }
}

let tasks = (window.__todoData && Array.isArray(window.__todoData.tasks)) ? window.__todoData.tasks : [];

function normalizePriority(priority) {
    return (priority || "").toString().trim().toLowerCase();
}

function normalizeStatus(status) {
    return (status || "").toString().trim().toLowerCase();
}

function getStatusLabel(status) {
    const normalized = normalizeStatus(status);
    if (normalized === "completed" || normalized === "done") {
        return "Completed";
    }
    if (normalized === "in process" || normalized === "in-process" || normalized === "inprogress" || normalized === "processing" || normalized === "in progress" || normalized === "inprogresss") {
        return "In Process";
    }
    return "Pending";
}

function getStatusBadge(status) {
    const label = getStatusLabel(status);
    if (label === "Completed") {
        return '<span class="badge bg-success">Completed</span>';
    }
    if (label === "In Process") {
        return '<span class="badge bg-warning">In Process</span>';
    }
    return '<span class="badge bg-secondary">Pending</span>';
}

function updateCounts() {
    let totalCount = tasks.length;
    if (document.getElementById("totaltask")) {
        document.getElementById("totaltask").textContent = totalCount;
    }
    let highCount = tasks.filter(task => normalizePriority(task.priority) === "high").length;
    let mediumCount = tasks.filter(task => normalizePriority(task.priority) === "medium").length;
    let lowCount = tasks.filter(task => normalizePriority(task.priority) === "low").length;
    if (document.getElementById("hightask")) {
        document.getElementById("hightask").textContent = highCount;
    }
    if (document.getElementById("mediumtask")) {
        document.getElementById("mediumtask").textContent = mediumCount;
    }
    if (document.getElementById("lowtask")) {
        document.getElementById("lowtask").textContent = lowCount;
    }
}

function renderTaskChart() {
    const chartCanvas = document.getElementById("taskChart");
    if (!chartCanvas || typeof Chart === "undefined") {
        return;
    }

    const completedCount = tasks.filter(task => getStatusLabel(task.status) === "Completed").length;
    const inProgressCount = tasks.filter(task => getStatusLabel(task.status) === "In Process").length;
    const pendingCount = tasks.filter(task => getStatusLabel(task.status) === "Pending").length;

    if (window.taskChartInstance) {
        window.taskChartInstance.destroy();
    }

    window.taskChartInstance = new Chart(chartCanvas, {
        type: "pie",
        data: {
            labels: ["Completed", "In Progress", "Pending"],
            datasets: [{
                data: [completedCount, inProgressCount, pendingCount],
                backgroundColor: ["#198754", "#ffc107", "#dc3545"],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: "bottom"
                }
            }
        }
    });
}

function exportTasksToExcel() {
    const rows = [
        ["S.No", "Task Title", "Task ID", "Days Left", "Status", "Priority", "From", "To"]
    ];

    tasks.forEach((task, index) => {
        const dueDate = new Date(task.to);
        const difference = dueDate - today;
        const days = Math.ceil(difference / (1000 * 60 * 60 * 24));
        rows.push([
            index + 1,
            task.task,
            task.taskid,
            days < 0 ? "Time Exceeded" : days === 0 ? "Today" : `${days} Days Left`,
            getStatusLabel(task.status),
            task.priority || "",
            task.from || "",
            task.to || ""
        ]);
    });

    const csvContent = rows.map(row => row.map(value => `"${String(value).replace(/"/g, '""')}"`).join(",")).join("\n");
    const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "tasks.csv";
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function exportTasksToPdf() {
    if (window.jspdf && typeof window.jspdf.jsPDF === "function") {
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF();
        pdf.setFontSize(16);
        pdf.text("Task Report", 14, 15);
        pdf.setFontSize(10);
        let y = 28;
        tasks.forEach((task, index) => {
            const line = `${index + 1}. ${task.task} | ${task.taskid} | ${getStatusLabel(task.status)} | ${task.priority || ""}`;
            pdf.text(line, 14, y);
            y += 7;
            if (y > 280) {
                pdf.addPage();
                y = 20;
            }
        });
        pdf.save("tasks.pdf");
        return;
    }

    window.print();
}

function addTask() {
    let task = document.getElementById("task").value;
    let duration = document.getElementById("duration").value;
    let taskid = document.getElementById("taskid").value;
    let from = document.getElementById("from").value;
    let to = document.getElementById("to").value;
    let priority = document.getElementById("priority").value;
    let addresult = document.getElementById("addresult");

    if (task === "" || duration === "" || taskid === "" || from === "" || to === "") {
        if (addresult) {
            addresult.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <p><strong>Failed!</strong> Fields are empty.</p>
            </div>`;
            setTimeout(() => {
                addresult.innerHTML = "";
            }, 4000);
        }
        return;
    }

    fetch("addtask.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
        },
        body: new URLSearchParams({
            task: task,
            duration: duration,
            taskid: taskid,
            from: from,
            to: to,
            priority: priority
        })
    })
    .then(response => response.json())
    .then(data => {
        if (addresult) {
            addresult.innerHTML = data.message || `
            <div class="alert alert-success alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <p><strong>Success! </strong>Task added.</p>
            </div>`;
            setTimeout(() => {
                addresult.innerHTML = "";
            }, 4000);
        }
        if (data.success) {
            document.getElementById("task").value = "";
            document.getElementById("duration").value = "";
            document.getElementById("taskid").value = "";
            document.getElementById("from").value = "";
            document.getElementById("to").value = "";
            document.getElementById("priority").value = "high";
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }
    })
    .catch(() => {
        if (addresult) {
            addresult.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <p><strong>Failed!</strong> Server error.</p>
            </div>`;
            setTimeout(() => {
                addresult.innerHTML = "";
            }, 4000);
        }
    });
}

window.onload = function () {
    updateCounts();
    renderTaskChart();
    if (document.getElementById("tablebody")) {
        displayTasks();
    }
};

function durationCalculation() {
    let from = document.getElementById("from").value;
    let to = document.getElementById("to").value;
    if (from && to) {
        let fromDate = new Date(from);
        let toDate = new Date(to);
        let diff = toDate - fromDate;
        let days = (diff / (1000 * 60 * 60 * 24)) + 1;
        document.getElementById("duration").value = days + " Days";
    }
}

let delid = "";
function deleteid(taskId) {
    delid = taskId;
    let content = document.getElementById("content");
    if (content) {
        content.innerHTML = `Do you to delete Task ID: <b>${delid}</b>?`;
    }
}

function notConfirmed() {
    let modal = bootstrap.Modal.getInstance(document.getElementById("deletemodal"));
    if (modal) {
        modal.hide();
    }
    location.reload();
}

function confirmed() {
    fetch("viewtask.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
        },
        body: new URLSearchParams({
            action: "delete",
            task_id: delid
        })
    })
    .then(() => {
        let modal = bootstrap.Modal.getInstance(document.getElementById("deletemodal"));
        if (modal) {
            modal.hide();
        }
        location.reload();
    });
}

let viewid = "";
function viewTask(taskid) {
    viewid = taskid;
    let task = tasks.find(t => t.taskid === viewid);
    if (task) {
        document.getElementById("viewTitle").value = task.task;
        document.getElementById("viewId").value = task.taskid;
        document.getElementById("viewFrom").value = task.from;
        document.getElementById("viewTo").value = task.to;
        document.getElementById("viewDuration").value = task.duration;
        document.getElementById("viewPriority").value = task.priority;
        document.getElementById("viewStatus").innerHTML = getStatusBadge(task.status);
    }
}

let editid = "";
function edit(taskId) {
    editid = taskId;
    let task = tasks.find(t => t.taskid === taskId);
    if (task) {
        document.getElementById("task").value = task.task;
        document.getElementById("taskid").value = task.taskid;
        document.getElementById("from").value = task.from;
        document.getElementById("to").value = task.to;
        document.getElementById("duration").value = task.duration;
        document.getElementById("priority").value = task.priority;
    }
}

function saveTask() {
    fetch("viewtask.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
        },
        body: new URLSearchParams({
            action: "edit",
            task: document.getElementById("task").value,
            taskid: document.getElementById("taskid").value,
            from: document.getElementById("from").value,
            to: document.getElementById("to").value,
            duration: document.getElementById("duration").value,
            priority: document.getElementById("priority").value,
            original_task_id: editid
        })
    })
    .then(() => {
        let modal = bootstrap.Modal.getInstance(document.getElementById("myModal"));
        if (modal) {
            modal.hide();
        }
        let msg = document.getElementById("msg");
        if (msg) {
            msg.innerHTML = `
            <div class="alert alert-success alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <p><strong>Success!</strong>Task saved.</p>
            </div>`;
        }
        setTimeout(() => {
            location.reload();
        }, 1000);
    });
}

let alertscount = document.getElementById("alertscount");
let alertsbody = document.getElementById("alertsbody");
let today = new Date();
let alertCount = 0;
if (alertsbody) {
    alertsbody.innerHTML = "";
}
tasks.forEach(task => {
    let dueDate = new Date(task.to);
    let difference = dueDate - today;
    let days = Math.ceil(difference / (1000 * 60 * 60 * 24));
    if (days >= 0 && days <= 2) {
        alertCount++;
        if (alertsbody) {
            alertsbody.innerHTML += `
            <tr>
                <td>${task.task}</td>
                <td>${task.taskid}</td>
                <td>${task.from}</td>
                <td>${task.to}</td>
                <td>${task.duration}</td>
                <td>
                    <span class="badge bg-danger">
                        ${days === 0 ? "Today" : `${days} ${days === 1 ? "Day" : "Days"}`}
                    </span>
                </td>
            </tr>`;
        }
    }
    if (days < 0) {
        alertCount++;
        if (alertsbody) {
            alertsbody.innerHTML += `
            <tr>
                <td>${task.task}</td>
                <td>${task.taskid}</td>
                <td>${task.from}</td>
                <td>${task.to}</td>
                <td>${task.duration}</td>
                <td>
                    <span class="badge bg-success">Completed</span>
                </td>
            </tr>`;
        }
        task.status = "Completed";
    }
});
if (alertscount) {
    alertscount.textContent = alertCount;
}
if (alertsbody && alertCount === 0) {
    alertsbody.innerHTML = `
    <tr>
        <td colspan="6" class="text-center text-muted">
            No alerts available
        </td>
    </tr>`;
}

function status(taskid, value) {
    const normalizedStatus = getStatusLabel(value);
    const task = tasks.find(item => item.taskid === taskid);
    if (task) {
        task.status = normalizedStatus;
    }
    updateCounts();
    renderTaskChart();
    displayTasks();

    fetch("viewtask.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
        },
        body: new URLSearchParams({
            action: "update_status",
            task_id: taskid,
            status: normalizedStatus
        })
    })
    .then(() => {
        location.reload();
    });
}

let taskToggle = 1;
function sortTasks() {
    if (taskToggle % 2 === 0) {
        tasks.sort((a, b) => a.task.localeCompare(b.task));
    } else {
        tasks.sort((a, b) => b.task.localeCompare(a.task));
    }
    taskToggle++;
    displayTasks();
}

let idToggle = 1;
function sortIds() {
    if (idToggle % 2 === 0) {
        tasks.sort((a, b) => a.taskid.localeCompare(b.taskid));
    } else {
        tasks.sort((a, b) => b.taskid.localeCompare(a.taskid));
    }
    idToggle++;
    displayTasks();
}

let statusToggle = 1;
function sortStatus() {
    if (statusToggle % 2 === 0) {
        tasks.sort((a, b) => a.status.localeCompare(b.status));
    } else {
        tasks.sort((a, b) => b.status.localeCompare(a.status));
    }
    statusToggle++;
    displayTasks();
}

let currentPage = 1;
let tasksPerPage = 5;
function displayTasks() {
    let tbody = document.getElementById("tablebody");
    if (!tbody) {
        return;
    }
    tbody.innerHTML = "";

    let searchValue = (document.getElementById("taskSearch") ? document.getElementById("taskSearch").value : "").trim().toLowerCase();
    let statusFilter = document.getElementById("statusFilter") ? document.getElementById("statusFilter").value : "all";

    let filteredTasks = tasks.filter(task => {
        let matchesSearch = searchValue === "" || task.task.toLowerCase().includes(searchValue);
        let matchesStatus = statusFilter === "all" || getStatusLabel(task.status) === statusFilter;
        return matchesSearch && matchesStatus;
    });

    if (filteredTasks.length === 0) {
        tbody.innerHTML = `
        <tr>
            <td colspan="7" class="text-center text-muted">
                No Tasks Available
            </td>
        </tr>`;
        return;
    }

    let start = (currentPage - 1) * tasksPerPage;
    let end = start + tasksPerPage;
    let pageTasks = filteredTasks.slice(start, end);
    let sno = start + 1;
    pageTasks.forEach(task => {
        let dueDate = new Date(task.to);
        let difference = dueDate - today;
        let days = Math.ceil(difference / (1000 * 60 * 60 * 24));
        tbody.innerHTML += `
        <tr>
            <td>${sno}</td>
            <td>${task.task}</td>
            <td>${task.taskid}</td>
            <td>${days < 0 ? "Time Exceeded" : days === 0 ? "Today" : `${days} Days Left`}</td>
            <td>
                ${getStatusBadge(task.status)}
            </td>
            <td>
                <div class="dropdown">
                    <i class="bi bi-caret-down-fill text-primary" data-bs-toggle="dropdown"> Status</i>
                    <ul class="dropdown-menu">
                        <li class="dropdown-item" onclick="status('${task.taskid}','Completed')"> Completed</li>
                        <li class="dropdown-item" onclick="status('${task.taskid}','In Process')"> In Process</li>
                        <li class="dropdown-item" onclick="status('${task.taskid}','Pending')"> Pending</li>
                    </ul>
                </div>
            </td>
            <td class="d-flex gap-1">
                <button class="btn btn-muted" onclick="viewTask('${task.taskid}')" data-bs-toggle="modal" data-bs-target="#viewModal">
                    <i class="bi bi-eye-fill text-primary"></i>
                </button>
                <button class="btn btn-muted" onclick="edit('${task.taskid}')" data-bs-toggle="modal" data-bs-target="#myModal">
                    <i class="bi bi-pencil-square text-success"></i>
                </button>
                <button class="btn btn-muted" onclick="deleteid('${task.taskid}')" data-bs-toggle="modal" data-bs-target="#deletemodal">
                    <i class="bi bi-trash3-fill text-danger"></i>
                </button>
            </td>
        </tr>`;
        sno++;
    });
    createPagination(filteredTasks.length);
}

function createPagination(totalItems) {
    let pagination = document.getElementById("pagination");
    if (!pagination) {
        return;
    }
    pagination.innerHTML = "";
    let totalPages = Math.ceil(totalItems / tasksPerPage);
    pagination.innerHTML += `
    <li class="page-item ${currentPage === 1 ? "disabled" : ""}">
        <a class="page-link" href="#" onclick="previousPage()">Previous</a>
    </li>`;
    for (let i = 1; i <= totalPages; i++) {
        pagination.innerHTML += `
        <li class="page-item ${currentPage === i ? "active" : ""}">
            <a class="page-link"
               href="#"
               onclick="goToPage(${i})">${i}</a>
        </li>`;
    }
    pagination.innerHTML += `
    <li class="page-item ${currentPage === totalPages ? "disabled" : ""}">
        <a class="page-link"
           href="#"
           onclick="nextPage()">Next</a>
    </li>`;
}

function nextPage() {
    let totalPages = Math.ceil(tasks.length / tasksPerPage);
    if (currentPage < totalPages) {
        currentPage++;
        displayTasks();
    }
}

function previousPage() {
    if (currentPage > 1) {
        currentPage--;
        displayTasks();
    }
}

function goToPage(page) {
    currentPage = page;
    displayTasks();
}

const menuBtn = document.querySelector(".navbar-toggler");
const sidebar = document.getElementById("sidebar");
if (menuBtn && sidebar) {
    menuBtn.addEventListener("click", function () {
        sidebar.classList.toggle("collapsed");
        menuBtn.setAttribute("aria-expanded", sidebar.classList.contains("collapsed") ? "false" : "true");
    });
}

document.addEventListener("DOMContentLoaded", function () {
    const searchField = document.getElementById("taskSearch");
    if (searchField) {
        searchField.addEventListener("input", displayTasks);
    }
    const statusFilter = document.getElementById("statusFilter");
    if (statusFilter) {
        statusFilter.addEventListener("change", displayTasks);
    }
});
