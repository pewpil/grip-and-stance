import app from '../../dist/server/server.js';

export default async (request) => app.fetch(request);
