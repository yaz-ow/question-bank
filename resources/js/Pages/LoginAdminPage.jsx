import LoginPortal from '../Components/Auth/LoginPortal';

export default function LoginAdminPage({ email = '', portal = 'admin' }) {
    return (
        <LoginPortal
            initialRole="admin"
            initialIdentifier={email}
            initialPortal={portal}
        />
    );
}
