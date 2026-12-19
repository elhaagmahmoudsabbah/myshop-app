import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './App';
import { fetchWorkspace, workspaceConfig } from './workspace';
import '../../css/cafe.css';
import '../../css/react-app.css';

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

const root = createRoot(document.getElementById('root'));
if (workspaceConfig) {
    fetchWorkspace().then(data => root.render(<App initialWorkspace={data} />)).catch(error => {
        root.render(<p className="modal-error" role="alert">{error.message}</p>);
    });
} else {
    root.render(<App />);
}
