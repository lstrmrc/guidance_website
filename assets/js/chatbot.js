// Chatbot functionality for OLSHCO Guidance System

// Initialize chatbot
document.addEventListener('DOMContentLoaded', function() {
    initializeChatbot();
});

function initializeChatbot() {
    const toggle = document.querySelector('.chatbot-toggle');
    const panel = document.querySelector('.chatbot-panel');
    const input = document.getElementById('chatInput');
    const sendBtn = document.querySelector('.chatbot-input button');
    
    if (toggle && panel) {
        // Remove any existing event listeners
        toggle.replaceWith(toggle.cloneNode(true));
        const newToggle = document.querySelector('.chatbot-toggle');
        
        newToggle.addEventListener('click', function(e) {
            e.preventDefault();
            panel.classList.toggle('active');
        });
    }
    
    if (sendBtn && input) {
        // Remove any existing event listeners
        sendBtn.replaceWith(sendBtn.cloneNode(true));
        const newSendBtn = document.querySelector('.chatbot-input button');
        
        newSendBtn.addEventListener('click', function(e) {
            e.preventDefault();
            sendMessage();
        });
        
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                sendMessage();
            }
        });
    }
}

// Send message to chatbot
function sendMessage() {
    const input = document.getElementById('chatInput');
    if (!input) return;
    
    const message = input.value.trim();
    if (!message) return;
    
    addMessage(message, 'user');
    input.value = '';
    
    // Show typing indicator
    showTypingIndicator();
    
    // Simulate thinking delay
    setTimeout(() => {
        hideTypingIndicator();
        const response = getBotResponse(message);
        addMessage(response, 'bot');
    }, 1000);
}

// Add message to chat
function addMessage(text, sender) {
    const messages = document.getElementById('chatMessages');
    if (!messages) return;
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${sender}`;
    messageDiv.textContent = text;
    messages.appendChild(messageDiv);
    messages.scrollTop = messages.scrollHeight;
}

// Show typing indicator
function showTypingIndicator() {
    const messages = document.getElementById('chatMessages');
    if (!messages) return;
    
    const typingDiv = document.createElement('div');
    typingDiv.className = 'message bot typing-indicator';
    typingDiv.id = 'typingIndicator';
    typingDiv.innerHTML = '<span>.</span><span>.</span><span>.</span>';
    messages.appendChild(typingDiv);
    messages.scrollTop = messages.scrollHeight;
}

// Hide typing indicator
function hideTypingIndicator() {
    const typingIndicator = document.getElementById('typingIndicator');
    if (typingIndicator) {
        typingIndicator.remove();
    }
}

// Get bot response based on question
function getBotResponse(question) {
    question = question.toLowerCase().trim();
    
    // Room location questions
    if (question.includes('room') || question.includes('where') || question.includes('location')) {
        if (question.includes('guidance')) {
            return "The guidance office is located at Room 201, 2nd Floor, Main Building. 🏢";
        } else if (question.includes('counselor')) {
            return "Counselors are available at the Guidance Office, Room 201, 2nd Floor, Main Building.";
        } else {
            return "The guidance office is located at Room 201, 2nd Floor, Main Building. Which room are you looking for?";
        }
    }
    
    // Office hours questions
    else if (question.includes('time') || question.includes('hour') || question.includes('open') || question.includes('close')) {
        return "Guidance office hours: Monday to Friday, 8:00 AM to 5:00 PM. Lunch break: 12:00 NN - 1:00 PM. We're closed on weekends and holidays. ⏰";
    }
    
    // Counselor availability
    else if (question.includes('counselor') || question.includes('available') || question.includes('guidance')) {
        if (question.includes('name')) {
            return "Our guidance counselors are: Ma'am Santos, Sir Reyes, and Ma'am Cruz. They are available during office hours by appointment.";
        } else {
            return "Our guidance counselors are available during office hours (Mon-Fri, 8AM-5PM). You can schedule an appointment through this system or visit the guidance office. 👥";
        }
    }
    
    // Schedule/appointment questions
    else if (question.includes('schedule') || question.includes('appointment') || question.includes('book')) {
        return "To schedule an appointment, please login to your student account. You can view available schedules for your course and block. For assistance, please contact the guidance office directly at Room 201. 📅";
    }
    
    // Registration questions
    else if (question.includes('register') || question.includes('sign up') || question.includes('create account')) {
        return "You can register by clicking the 'Register' button on the homepage. You'll need your student ID, email, and personal information. If you encounter any issues, please visit the guidance office. 📝";
    }
    
    // Login questions
    else if (question.includes('login') || question.includes('sign in')) {
        return "Click the 'Login' button to access your account. Use your registered email and password. If you forgot your password, please contact the guidance office for assistance. 🔑";
    }
    
    // Course/block questions
    else if (question.includes('block') || question.includes('course') || question.includes('year')) {
        return "We offer courses in: \n• BS Information Technology (BSIT)\n• Hospitality Management (HM)\n• Criminology (CRIM)\n• Office Administration (OAD)\n• Education (EDUC)\n\nEach course has different block sections per year level. Check with your department for your specific block assignment. 📚";
    }
    
    // Contact information
    else if (question.includes('contact') || question.includes('email') || question.includes('phone') || question.includes('call')) {
        return "You can contact the guidance office:\n📞 Phone: (123) 456-7890\n📧 Email: guidance@olshco.edu.ph\n📍 Location: Room 201, 2nd Floor, Main Building";
    }
    
    // Help
    else if (question.includes('help') || question.includes('support') || question.includes('assist')) {
        return "I can help you with:\n• Room locations\n• Office hours\n• Counselor availability\n• Scheduling appointments\n• Course information\n• Contact details\n\nWhat would you like to know? 🤔";
    }
    
    // Greetings
    else if (question.match(/^(hi|hello|hey|good morning|good afternoon|good evening)$/)) {
        return "Hello! 👋 Welcome to OLSHCO Guidance System. How can I assist you today?";
    }
    
    // Thank you
    else if (question.includes('thank')) {
        return "You're welcome! 😊 Is there anything else I can help you with?";
    }
    
    // Default response
    else {
        return "I'm here to help with questions about:\n\n• Room locations\n• Office hours (8AM-5PM, Mon-Fri)\n• Counselor availability\n• Scheduling appointments\n• Course and block information\n• Contact details\n\nPlease ask me about any of these topics! 😊";
    }
}

// Close chatbot when clicking outside
document.addEventListener('click', function(event) {
    const chatbot = document.querySelector('.chatbot-container');
    const panel = document.querySelector('.chatbot-panel');
    const toggle = document.querySelector('.chatbot-toggle');
    
    if (chatbot && panel && toggle) {
        if (!chatbot.contains(event.target) && panel.classList.contains('active')) {
            panel.classList.remove('active');
        }
    }
});