# Credentia — API CI/CD Documentation

**Project:** Automating the API Lifecycle: Implementing CI/CD  
**Application:** Credentia — Academic Credential Management System

## 1. Project overview

Credentia is a PHP and MySQL web application that allows alumni to request academic credentials and registrar staff to manage requests. The CI/CD implementation moves the application from local development to an automated build, testing and cloud deployment workflow.

## 2. Chosen tools and deployment target

| Tool | Purpose |
|---|---|
| Git and GitHub | Source control and repository hosting |
| GitHub Actions | Automated continuous integration |
| Docker and Docker Compose | Consistent PHP/Apache and MySQL test environment |
| Composer and PHPUnit | PHP dependencies, unit and integration testing |
| Railway | Cloud application deployment and MySQL hosting |
| MySQL Workbench | Database administration and schema migration |

Repository: https://github.com/reyrey2006-boop/Credentia-CICD  
Live application: https://credentia-cicd-production.up.railway.app/welcome.php  
Health endpoint: https://credentia-cicd-production.up.railway.app/api/health.php

## 3. Preparation and planning

The application uses a PHP API, a MySQL database and a browser-based interface. Environment variables separate local and cloud database settings. Unit tests validate individual functions, while integration tests check API behavior. Docker provides a consistent environment for running these tests.

## 4. How to manually trigger the pipeline

From the project root in VS Code, make a small change to `welcome.php`, such as updating its version label. Save the file and run:

```powershell
git switch main
git status
git add welcome.php
git commit -m "Demonstrate continuous deployment"
git push origin main
```

Open the repository's **Actions** tab to monitor the workflow. If the workflow also declares `workflow_dispatch`, it can be triggered directly using **Actions → select workflow → Run workflow → main → Run workflow**. If that button is absent, use the push method above.

## 5. Step-by-step pipeline walkthrough

1. **Trigger:** A push to `main` starts the GitHub Actions workflow.
2. **Checkout:** The runner retrieves the source code for the commit.
3. **Build:** Docker builds the application image and Docker Compose starts the test services.
4. **Test:** PHPUnit executes the unit and integration tests. Failed tests must stop the successful build path.
5. **Artifact:** Successful CI runs produce a Docker image artifact and test results for download.
6. **Deployment gate:** Railway tracks the `main` branch. Enable and verify **Wait for CI** so deployment waits for successful checks.
7. **Deployment:** Railway builds and deploys the source commit using the Dockerfile. The application connects to its cloud MySQL database through environment variables.
8. **Verification:** Configure Railway's health check to `/api/health.php`. Open the public health endpoint and confirm a successful response and database connectivity. Verify the visible application change online.

**Flow:** Push to main → Docker build → Unit and integration tests → Artifact → Railway deployment → API health verification.

**Implementation distinction:** Railway's GitHub-source deployment rebuilds the source commit; it does not necessarily deploy the exact image artifact exported by CI. The activity brief specifically requires deployment of the artifact and a post-deployment health check in the pipeline. Verify or complete these requirements before claiming full compliance. A Railway health check and a manual browser check are not proof of a separate automated post-deployment pipeline check.

## 6. Local execution and testing

Start Docker Desktop, then run from the project root:

```powershell
docker compose up -d --build
docker compose ps
docker compose exec -e API_BASE_URL=http://127.0.0.1 app vendor/bin/phpunit
```

Open `http://localhost:8080` if the configured local port is 8080. Use fictional accounts and records for testing. Do not commit `.env`, passwords or production records.

## 7. Demonstration procedure

- Show the running application and its health endpoint.
- Show the unit and integration tests and the CI workflow configuration in the repository.
- Make a small visible change and push it to `main`.
- Show the successful GitHub Actions run and generated artifacts.
- Show the matching Railway deployment and the updated live page.
- Verify the health endpoint after deployment.

## 8. Problems encountered and solutions

| Problem | Resolution |
|---|---|
| Docker Engine unavailable | Started Docker Desktop before building containers. |
| Cloud database connection failed | Separated the public TCP hostname and port in MySQL Workbench. |
| GitHub repository not visible in Railway | Configured repository access for the Railway GitHub App. |
| Login API returned invalid JSON | Investigated premature PHP output, corrected PHP file formatting and improved session error handling and logging. |

## 9. Results and limitations

The project owner reported successful CI runs, cloud database migration, live website deployment, login and subsequent production testing and automatic deployment. The cloud database contains ten imported tables. Attach current screenshots and logs as evidence. Exact test totals, deployment gating, artifact reuse and automated post-deployment verification must be checked against the current workflow; the earlier project archive does not contain the final CI/CD configuration.

## 10. Submission evidence

| Required deliverable | Evidence to submit |
|---|---|
| Working API | Live URL and health response |
| Test suite | Current unit and integration test files |
| CI/CD configuration | Current workflow YAML and relevant deployment configuration |
| Documentation | This README.md |
| Demonstration | Live small-change deployment, CI results and updated page |

Optional screenshots: Docker containers, PHPUnit results, GitHub Actions run, artifacts, Railway deployment, cloud database tables, API health response and updated live page. Hide passwords, tokens and personal information.

## 11. Conclusion

Credentia demonstrates how automated building, testing and cloud deployment can reduce manual work and improve the reliability of application updates. The CI/CD workflow provides a repeatable process for validating changes and releasing the application. Final compliance depends on verifying the deployment gate, artifact deployment and automated health verification required by the activity brief.
