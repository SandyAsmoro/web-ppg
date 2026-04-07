import React, { useState } from 'react';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { Alert, AlertTitle, AlertDescription } from '@/components/ui/alert';
import { CheckCircle, AlertCircle, Clock, Play, Settings } from 'lucide-react';

export default function PusherMigrationGuide() {
  const [step, setStep] = useState(1);

  const steps = [
    {
      number: 1,
      title: "Create Pusher Account",
      description: "Sign up and create a Pusher application",
      details: [
        "Visit https://pusher.com",
        "Sign up with your email",
        "Create a new application",
        "Choose Sandbox plan (free for testing)"
      ],
      icon: <Settings className="w-6 h-6" />
    },
    {
      number: 2,
      title: "Get Credentials",
      description: "Copy your Pusher App credentials",
      details: [
        "Go to Settings/Keys tab",
        "Copy App ID",
        "Copy Key",
        "Copy Secret",
        "Note your Cluster (e.g., mt1)"
      ],
      icon: <AlertCircle className="w-6 h-6" />
    },
    {
      number: 3,
      title: "Update .env File",
      description: "Add Pusher credentials to your environment file",
      details: [
        "Open .env in your project",
        "Set BROADCAST_CONNECTION=pusher",
        "Add PUSHER_APP_ID=your_app_id",
        "Add PUSHER_APP_KEY=your_key",
        "Add PUSHER_APP_SECRET=your_secret",
        "Add PUSHER_APP_CLUSTER=mt1"
      ],
      icon: <Settings className="w-6 h-6" />
    },
    {
      number: 4,
      title: "Install Dependencies",
      description: "Install Pusher JavaScript library",
      details: [
        "Run: npm install pusher-js",
        "Wait for installation to complete",
        "Verify no errors in console"
      ],
      icon: <Clock className="w-6 h-6" />
    },
    {
      number: 5,
      title: "Build Frontend",
      description: "Rebuild your frontend assets",
      details: [
        "Run: npm run dev (for development)",
        "Or: npm run build (for production)",
        "Wait for build to complete",
        "Check for any errors"
      ],
      icon: <Play className="w-6 h-6" />
    },
    {
      number: 6,
      title: "Clear Cache",
      description: "Clear Laravel configuration cache",
      details: [
        "Run: php artisan config:clear",
        "Run: php artisan cache:clear",
        "Restart Laravel server"
      ],
      icon: <Settings className="w-6 h-6" />
    },
    {
      number: 7,
      title: "Test Connection",
      description: "Verify Pusher is working",
      details: [
        "Open your app in browser",
        "Go to Pusher Dashboard Console",
        "Perform an action that triggers broadcast",
        "Check if event appears in Pusher Console"
      ],
      icon: <CheckCircle className="w-6 h-6" />
    }
  ];

  const features = [
    {
      title: "Public Channels",
      channels: ["generus-channel"],
      events: ["generus.created", "generus.updated", "generus.deleted"],
      status: "✅ Working"
    },
    {
      title: "Private Channels",
      channels: ["fund-management", "App.Models.User.{id}"],
      events: ["FundUpdated", "FormAssigned"],
      status: "✅ Working"
    }
  ];

  const troubleshooting = [
    {
      issue: "VITE_PUSHER_APP_KEY is undefined",
      solutions: [
        "Verify .env has correct values",
        "Restart Laravel server: php artisan serve",
        "Restart Vite: npm run dev",
        "Clear browser cache"
      ]
    },
    {
      issue: "Failed to connect to Pusher",
      solutions: [
        "Check internet connection",
        "Verify credentials from Pusher Dashboard",
        "Verify cluster is correct",
        "Check browser console for errors"
      ]
    },
    {
      issue: "Events not appearing in Console",
      solutions: [
        "Verify BROADCAST_CONNECTION=pusher in .env",
        "Run: php artisan cache:clear",
        "Restart Laravel server",
        "Check storage/logs/laravel.log for errors"
      ]
    },
    {
      issue: "pusher-js not found",
      solutions: [
        "Run: npm install pusher-js",
        "Delete node_modules: rm -rf node_modules",
        "Run: npm install again",
        "Rebuild: npm run dev"
      ]
    }
  ];

  return (
    <div className="w-full max-w-4xl mx-auto p-6 space-y-8">
      <div className="space-y-2">
        <h1 className="text-3xl font-bold">Pusher WebSocket Setup Guide</h1>
        <p className="text-gray-600">Complete guide for migrating from Laravel Reverb to Pusher</p>
      </div>

      {/* Steps */}
      <div className="space-y-4">
        <h2 className="text-2xl font-semibold">Setup Steps</h2>
        <div className="space-y-3">
          {steps.map((item) => (
            <Card 
              key={item.number} 
              className="cursor-pointer hover:shadow-lg transition-shadow"
              onClick={() => setStep(item.number)}
            >
              <CardHeader className={`pb-3 ${step === item.number ? 'bg-blue-50' : ''}`}>
                <div className="flex items-center gap-4">
                  <div className={`p-2 rounded-lg ${step === item.number ? 'bg-blue-200 text-blue-700' : 'bg-gray-200 text-gray-700'}`}>
                    {item.icon}
                  </div>
                  <div className="flex-1">
                    <CardTitle className="text-lg">
                      Step {item.number}: {item.title}
                    </CardTitle>
                    <p className="text-sm text-gray-600">{item.description}</p>
                  </div>
                  {step === item.number && <CheckCircle className="w-5 h-5 text-blue-600" />}
                </div>
              </CardHeader>
              {step === item.number && (
                <CardContent className="bg-blue-50">
                  <ul className="space-y-2">
                    {item.details.map((detail, idx) => (
                      <li key={idx} className="flex items-start gap-3">
                        <span className="text-blue-600 font-bold">•</span>
                        <span>{detail}</span>
                      </li>
                    ))}
                  </ul>
                </CardContent>
              )}
            </Card>
          ))}
        </div>
      </div>

      {/* Features */}
      <div className="space-y-4">
        <h2 className="text-2xl font-semibold">Broadcast Channels</h2>
        <div className="grid md:grid-cols-2 gap-4">
          {features.map((feature, idx) => (
            <Card key={idx}>
              <CardHeader>
                <CardTitle className="text-lg">{feature.title}</CardTitle>
              </CardHeader>
              <CardContent className="space-y-4">
                <div>
                  <p className="font-semibold text-sm text-gray-700 mb-2">Channels:</p>
                  <ul className="space-y-1">
                    {feature.channels.map((ch, i) => (
                      <li key={i} className="text-sm text-gray-600">• {ch}</li>
                    ))}
                  </ul>
                </div>
                <div>
                  <p className="font-semibold text-sm text-gray-700 mb-2">Events:</p>
                  <ul className="space-y-1">
                    {feature.events.map((ev, i) => (
                      <li key={i} className="text-sm text-gray-600">• {ev}</li>
                    ))}
                  </ul>
                </div>
                <Alert className="mt-4 border-green-200 bg-green-50">
                  <CheckCircle className="w-4 h-4 text-green-600" />
                  <AlertTitle className="text-green-800">{feature.status}</AlertTitle>
                </Alert>
              </CardContent>
            </Card>
          ))}
        </div>
      </div>

      {/* Troubleshooting */}
      <div className="space-y-4">
        <h2 className="text-2xl font-semibold">Troubleshooting</h2>
        <div className="space-y-3">
          {troubleshooting.map((item, idx) => (
            <Card key={idx}>
              <CardHeader className="pb-3">
                <CardTitle className="text-lg text-red-600">{item.issue}</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-2">
                  <p className="font-semibold text-sm">Solutions:</p>
                  <ul className="space-y-2">
                    {item.solutions.map((solution, i) => (
                      <li key={i} className="flex items-start gap-2 text-sm">
                        <span className="text-orange-500">▸</span>
                        <span>{solution}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>
      </div>

      {/* Key Credentials Template */}
      <Card className="border-blue-200 bg-blue-50">
        <CardHeader>
          <CardTitle className="text-lg">📝 Credentials Template</CardTitle>
        </CardHeader>
        <CardContent>
          <pre className="bg-white p-4 rounded border text-sm overflow-x-auto">
{`BROADCAST_CONNECTION=pusher

# Pusher Broadcasting Configuration
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=mt1
PUSHER_HOST=api-mt1.pusher.com
PUSHER_PORT=443
PUSHER_SCHEME=https

# Vite Pusher Configuration
VITE_PUSHER_APP_KEY=\${PUSHER_APP_KEY}
VITE_PUSHER_APP_CLUSTER=\${PUSHER_APP_CLUSTER}`}
          </pre>
        </CardContent>
      </Card>

      {/* Summary */}
      <Alert className="border-green-200 bg-green-50">
        <CheckCircle className="w-4 h-4 text-green-600" />
        <AlertTitle className="text-green-800">✅ Migration Ready</AlertTitle>
        <AlertDescription className="text-green-700 mt-2">
          Your application is ready for Pusher WebSocket! Follow the steps above and your real-time features will be live.
        </AlertDescription>
      </Alert>
    </div>
  );
}
