# Shoppixx New Stack (React + Node)

The legacy PHP app is still available in the same project root for reference during migration.

## Run the new app

### Backend

1. Copy `backend/.env.example` to `backend/.env`
2. Run:
   - `cd backend`
   - `npm run dev`

### Frontend

1. Copy `frontend/.env.example` to `frontend/.env`
2. Run:
   - `cd frontend`
   - `npm run dev`

## Notes

- Frontend API base URL: `VITE_API_BASE_URL`
- Frontend uploads URL: `VITE_UPLOADS_BASE_URL`
- Legacy PHP pages remain available while React/Node parity is completed.
