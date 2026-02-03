from playwright.sync_api import sync_playwright, expect
import os

def run(playwright):
    browser = playwright.chromium.launch(headless=True)
    context = browser.new_context()
    page = context.new_page()

    # 1. Landing Page
    print("Navigating to Landing Page...")
    page.goto("http://localhost:8000")

    # Expect title
    expect(page).to_have_title("CompressorForge Pro")

    # Screenshot Landing
    os.makedirs("/home/jules/verification", exist_ok=True)
    page.screenshot(path="/home/jules/verification/landing.png")
    print("Screenshot Landing saved.")

    # 2. Upload File
    print("Uploading file...")
    # Find input[type=file] inside DropzoneUpload
    # It is hidden, so we need to set input files on it directly or make it visible?
    # Playwright handles hidden inputs if we locate them.
    page.set_input_files('input[type="file"]', 'test_image.jpg')

    # Triggers upload automatically via @change

    # 3. Wait for Dashboard
    # Should redirect to /sessions/{id}
    print("Waiting for redirection...")
    page.wait_for_url("**/sessions/**")

    expect(page.get_by_text("Session Dashboard")).to_be_visible()

    # 4. Wait for file in list
    print("Waiting for file to appear...")
    expect(page.get_by_text("test_image.jpg")).to_be_visible()

    # Wait for status to be 'done' (polling)
    # The status badge should eventually show "done"
    print("Waiting for completion...")
    expect(page.locator("text=done")).to_be_visible(timeout=10000)

    page.screenshot(path="/home/jules/verification/dashboard.png")
    print("Screenshot Dashboard saved.")

    browser.close()

if __name__ == "__main__":
    with sync_playwright() as playwright:
        run(playwright)
